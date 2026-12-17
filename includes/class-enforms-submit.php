<?php
/**
 * Handling submissions (AJAX, or a normal POST without JavaScript): spam checks,
 * validation, the entry, notification emails and the auto-reply.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Submit {

    public static function init() {
        add_action('wp_ajax_enforms_submit', array(__CLASS__, 'ajax'));
        add_action('wp_ajax_nopriv_enforms_submit', array(__CLASS__, 'ajax'));
        add_action('admin_post_enforms_submit', array(__CLASS__, 'post'));
        add_action('admin_post_nopriv_enforms_submit', array(__CLASS__, 'post'));
    }

    /**
     * Raw POST data (sanitized field by field afterwards).
     */
    private static function input() {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public form (page caching breaks nonces); protected by same_site(), honeypot, time trap, rate limit and optional CAPTCHA.
        return map_deep(wp_unslash($_POST), 'sanitize_textarea_field');
    }

    /**
     * Only requests sent from this site's pages.
     */
    private static function same_site() {
        $source = '';
        if (!empty($_SERVER['HTTP_ORIGIN'])) {
            $source = sanitize_text_field(wp_unslash($_SERVER['HTTP_ORIGIN']));
        } elseif (!empty($_SERVER['HTTP_REFERER'])) {
            $source = sanitize_text_field(wp_unslash($_SERVER['HTTP_REFERER']));
        }
        return $source === '' || wp_parse_url($source, PHP_URL_HOST) === wp_parse_url(home_url(), PHP_URL_HOST);
    }

    /**
     * At most 20 submissions per IP every 10 minutes.
     */
    private static function rate_limited() {
        $key = 'enforms_rl_' . md5(EnForms_Spam::ip());
        $n = (int) get_transient($key);
        if ($n >= 20) {
            return true;
        }
        set_transient($key, $n + 1, 10 * MINUTE_IN_SECONDS);
        return false;
    }

    /**
     * @return array success, message, redirect, errors (field id => message), values.
     */
    public static function process($post, $js) {
        $form = EnForms_Forms::get(isset($post['enf_form']) ? absint($post['enf_form']) : 0);
        $fail = function ($message, $errors = array(), $values = array()) {
            return array('success' => false, 'message' => $message, 'errors' => $errors, 'values' => $values, 'redirect' => '');
        };
        if (!$form) {
            return $fail(__('This form is no longer available.', 'enwebs-form-builder'));
        }
        // Signed-in users must send a valid nonce. For visitors, cached pages can hold expired nonces, so
        // their submissions are protected by same_site(), the honeypot, the time trap, the rate limit and the CAPTCHA.
        if (is_user_logged_in() && (empty($post['enforms_nonce']) || !wp_verify_nonce(sanitize_text_field($post['enforms_nonce']), 'enforms_submit'))) {
            return $fail(__('Your session has expired. Please reload the page and try again.', 'enwebs-form-builder'));
        }
        if (!self::same_site()) {
            return $fail(__('Please reload the page and try again.', 'enwebs-form-builder'));
        }
        if (self::rate_limited()) {
            return $fail(__('Too many messages in a short time. Please try again later.', 'enwebs-form-builder'));
        }
        $spam = EnForms_Spam::check($post, $js);
        if (is_wp_error($spam)) {
            return $fail($spam->get_error_message());
        }
        /**
         * Filters whether the form accepts this submission (add-ons close forms by date or entry limit).
         *
         * @param true|WP_Error $ok   WP_Error to stop with its message.
         * @param array         $form Form.
         * @param array         $post Raw POST data.
         */
        $ok = apply_filters('enforms_pre_submit', true, $form, $post);
        if (is_wp_error($ok)) {
            return $fail($ok->get_error_message());
        }

        $raw = isset($post['enf']) && is_array($post['enf']) ? $post['enf'] : array();
        $values = array();
        $errors = array();
        foreach (EnForms_Forms::input_fields($form) as $field) {
            $value = EnForms_Fields::sanitize($field, isset($raw[$field['id']]) ? $raw[$field['id']] : '');
            /**
             * Filters whether a field is checked and kept (add-ons hide fields with conditional logic).
             *
             * @param bool  $active Default true.
             * @param array $field  Field.
             * @param array $raw    All raw values.
             * @param array $form   Form.
             */
            if (!apply_filters('enforms_field_active', true, $field, $raw, $form)) {
                continue;
            }
            $values[$field['id']] = $value;
            $error = EnForms_Fields::validate($field, $value);
            if ($error !== '') {
                $errors[$field['id']] = $error;
            }
        }
        /**
         * Filters the validation errors of a submission.
         *
         * @param array $errors Field id => message.
         * @param array $values Field id => value.
         * @param array $form   Form.
         */
        $errors = (array) apply_filters('enforms_validation_errors', $errors, $values, $form);
        if ($errors) {
            return $fail(__('Please check the fields marked in red.', 'enwebs-form-builder'), $errors, $values);
        }

        $meta = array(
            'ip' => EnForms_Spam::ip(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
            'page_url' => isset($post['enf_page']) ? esc_url_raw($post['enf_page']) : '',
        );
        /**
         * Filters the values of a valid submission before they are stored and emailed
         * (add-ons save uploaded files here). A WP_Error stops the submission.
         *
         * @param array|WP_Error $values Field id => value.
         * @param array          $form   Form.
         * @param array          $meta   ip, user_agent, page_url.
         */
        $values = apply_filters('enforms_submission_values', $values, $form, $meta);
        if (is_wp_error($values)) {
            return $fail($values->get_error_message());
        }
        $entry_id = $form['settings']['store_entries'] ? EnForms_Entries::add($form, $values, $meta) : 0;
        $meta['entry_id'] = $entry_id;

        self::notify($form, $values, $meta);

        /**
         * Fires after a valid submission (integrations hook in here).
         *
         * @param int   $entry_id Entry id (0 when entries are not stored).
         * @param array $form     Form.
         * @param array $values   Field id => value.
         * @param array $meta     ip, user_agent, page_url, entry_id.
         */
        do_action('enforms_submitted', $entry_id, $form, $values, $meta);

        $s = $form['settings'];
        $redirect = $s['success_type'] === 'redirect' && $s['redirect_url'] !== '' ? EnForms_Tags::replace($s['redirect_url'], $form, $values, $meta) : '';
        return array(
            'success' => true,
            'message' => EnForms_Tags::replace($s['success_message'], $form, $values, $meta, true),
            'redirect' => $redirect,
            'errors' => array(),
            'values' => array(),
            'hide' => (bool) $s['hide_form'],
        );
    }

    /* ------------------------------------------------------------------ Emails */

    public static function email_html($title, $body) {
        $site = esc_html(wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES));
        return '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#f1f5f9;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif">'
            . '<div style="max-width:600px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0">'
            . '<div style="padding:20px 26px;background:#4f46e5;color:#fff;font-size:18px;font-weight:700">' . esc_html($title) . '</div>'
            . '<div style="padding:22px 26px;color:#0f172a;font-size:15px;line-height:1.6">' . $body . '</div>'
            . '<div style="padding:14px 26px;background:#f8fafc;color:#64748b;font-size:12px">' . $site . '</div>'
            . '</div></body></html>';
    }

    private static function message_html($text, $form, $values, $meta) {
        // Each line keeps its breaks; {all_fields} becomes a table.
        $parts = explode('{all_fields}', $text);
        $out = array();
        foreach ($parts as $part) {
            $out[] = nl2br(EnForms_Tags::replace($part, $form, $values, $meta, true));
        }
        return implode(EnForms_Tags::all_fields($form, $values, true), $out);
    }

    public static function notify($form, $values, $meta) {
        $s = $form['settings'];
        $html = array('Content-Type: text/html; charset=UTF-8');

        if ($s['notification']['enabled']) {
            $n = $s['notification'];
            $to = array_filter(array_map('trim', explode(',', EnForms_Tags::replace($n['to'], $form, $values, $meta))), 'is_email');
            if ($to) {
                $headers = $html;
                if ($n['reply_to'] !== '' && !empty($values[$n['reply_to']]) && is_email($values[$n['reply_to']])) {
                    $headers[] = 'Reply-To: ' . $values[$n['reply_to']];
                }
                $from_name = $n['from_name'] !== '' ? EnForms_Tags::replace($n['from_name'], $form, $values, $meta) : '';
                $set_name = function ($name) use ($from_name) {
                    return $from_name !== '' ? $from_name : $name;
                };
                add_filter('wp_mail_from_name', $set_name, 1000);
                $subject = EnForms_Tags::replace($n['subject'], $form, $values, $meta);
                $body = self::message_html($n['message'], $form, $values, $meta);
                if ($meta['entry_id']) {
                    $body .= '<p style="margin:22px 0 0"><a href="' . esc_url(admin_url('admin.php?page=enforms-entries&entry=' . $meta['entry_id'])) . '" style="display:inline-block;padding:10px 18px;border-radius:8px;background:#4f46e5;color:#fff;text-decoration:none;font-weight:600">' . esc_html__('Open the entry', 'enwebs-form-builder') . '</a></p>';
                }
                wp_mail($to, $subject, self::email_html($subject, $body), $headers);
                remove_filter('wp_mail_from_name', $set_name, 1000);
            }
        }

        if ($s['confirmation']['enabled']) {
            $c = $s['confirmation'];
            $email = $c['to'] !== '' && !empty($values[$c['to']]) ? $values[$c['to']] : '';
            if (is_email($email)) {
                $subject = EnForms_Tags::replace($c['subject'], $form, $values, $meta);
                wp_mail($email, $subject, self::email_html($subject, self::message_html($c['message'], $form, $values, $meta)), $html);
            }
        }
    }

    /* ------------------------------------------------------------------ Endpoints */

    public static function ajax() {
        $result = self::process(self::input(), true);
        wp_send_json(array('success' => $result['success'], 'data' => array(
            'message' => $result['message'],
            'redirect' => $result['redirect'],
            'errors' => (object) $result['errors'],
            'hide' => !empty($result['hide']),
        )));
    }

    /**
     * Without JavaScript: process and go back to the page with the result.
     */
    public static function post() {
        $post = self::input();
        $result = self::process($post, false);
        if ($result['success'] && $result['redirect'] !== '') {
            wp_safe_redirect($result['redirect']);
            exit;
        }
        $token = wp_generate_password(20, false, false);
        set_transient('enforms_flash_' . $token, $result, 10 * MINUTE_IN_SECONDS);
        $back = isset($post['enf_page']) ? esc_url_raw($post['enf_page']) : home_url('/');
        $back = wp_validate_redirect($back, home_url('/'));
        $form_id = isset($post['enf_form']) ? absint($post['enf_form']) : 0;
        wp_safe_redirect(add_query_arg(array('enf_result' => $token, 'enf_form' => $form_id), $back) . '#enform-' . $form_id);
        exit;
    }

    /**
     * Result of a no-JavaScript submission for this form, if any.
     */
    public static function flash($form_id) {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- the random token only reads a temporary result.
        if (empty($_GET['enf_result']) || empty($_GET['enf_form']) || absint($_GET['enf_form']) !== (int) $form_id) {
            return null;
        }
        $data = get_transient('enforms_flash_' . sanitize_key(wp_unslash($_GET['enf_result'])));
        // phpcs:enable
        return is_array($data) ? $data : null;
    }
}
