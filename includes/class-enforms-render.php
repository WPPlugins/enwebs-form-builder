<?php
/**
 * Showing forms: [enform id="…"] shortcode, assets, styles and the preview page.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Render {

    private static $count = 0;

    public static function init() {
        add_shortcode('enform', array(__CLASS__, 'shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register'));
        add_action('template_redirect', array(__CLASS__, 'preview'));
    }

    public static function themes() {
        return array(
            'modern' => __('Modern', 'enwebs-form-builder'),
            'classic' => __('Classic', 'enwebs-form-builder'),
            'rounded' => __('Rounded', 'enwebs-form-builder'),
            'minimal' => __('Minimal', 'enwebs-form-builder'),
            'dark' => __('Dark', 'enwebs-form-builder'),
            'theme' => __('Use my theme\'s styles', 'enwebs-form-builder'),
        );
    }

    public static function register() {
        wp_register_style('enforms', ENFORMS_URL . 'assets/css/front.css', array(), enforms_asset_ver('assets/css/front.css'));
        wp_register_script('enforms', ENFORMS_URL . 'assets/js/front.js', array(), enforms_asset_ver('assets/js/front.js'), array('in_footer' => true, 'strategy' => 'defer'));
        $c = EnForms_Spam::captcha();
        wp_localize_script('enforms', 'enforms_vars', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'captcha' => $c ? array('provider' => $c['provider'], 'site' => $c['site']) : null,
            'i18n' => array(
                'required' => __('This field is required.', 'enwebs-form-builder'),
                'error' => __('Something went wrong. Please try again.', 'enwebs-form-builder'),
                'fix' => __('Please check the fields marked in red.', 'enwebs-form-builder'),
                'sending' => __('Sending…', 'enwebs-form-builder'),
            ),
        ));
    }

    public static function enqueue() {
        if (!wp_style_is('enforms', 'registered')) {
            self::register();
        }
        wp_enqueue_style('enforms');
        wp_enqueue_script('enforms');
        EnForms_Spam::enqueue();
        /**
         * Fires when a form's assets are loaded (add-ons load their own).
         */
        do_action('enforms_enqueue');
    }

    public static function shortcode($atts) {
        $a = shortcode_atts(array('id' => 0, 'title' => 'no'), $atts, 'enform');
        return wp_kses(self::form((int) $a['id'], $a['title'] === 'yes'), EnForms_Kses::ui());
    }

    /**
     * Full HTML of a form.
     */
    public static function form($id, $show_title = false) {
        $form = EnForms_Forms::get($id);
        if (!$form) {
            return current_user_can('edit_pages') ? '<p class="enf-missing">' . esc_html__('Enwebs Form Builder: this form does not exist.', 'enwebs-form-builder') . '</p>' : '';
        }
        self::enqueue();
        self::$count++;
        $uid = 'enf-' . $form['id'] . '-' . self::$count;
        $s = $form['settings'];

        // Result of a submission without JavaScript.
        $flash = EnForms_Submit::flash($form['id']);
        if ($flash && $flash['success'] && $s['hide_form']) {
            return '<div class="enf-wrap enf-theme-' . esc_attr($s['theme']) . '"' . self::style($s) . ' id="enform-' . esc_attr($form['id']) . '"><div class="enf-success" role="status">' . wp_kses_post(wpautop($flash['message'])) . '</div></div>';
        }
        $values = $flash && !$flash['success'] ? $flash['values'] : array();
        $errors = $flash && !$flash['success'] ? $flash['errors'] : array();

        /**
         * Filters a form before it is shown (add-ons can hide it, e.g. when it is closed).
         *
         * @param string|null $html Null to show the form, or HTML to show instead.
         * @param array       $form Form.
         */
        $instead = apply_filters('enforms_before_render', null, $form);
        if ($instead !== null) {
            return $instead;
        }

        $html = '<div class="enf-wrap enf-theme-' . esc_attr($s['theme']) . '"' . self::style($s) . ' id="enform-' . esc_attr($form['id']) . '">';
        if ($show_title) {
            $html .= '<h3 class="enf-title">' . esc_html($form['title']) . '</h3>';
        }
        $html .= '<form class="enf-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" novalidate data-form="' . esc_attr($form['id']) . '"'
            /**
             * Filters extra attributes of the <form> element.
             *
             * @param string $attrs Attributes.
             * @param array  $form  Form.
             */
            . apply_filters('enforms_form_attributes', '', $form) . '>';
        $html .= '<input type="hidden" name="action" value="enforms_submit"><input type="hidden" name="enf_form" value="' . esc_attr($form['id']) . '">' . wp_nonce_field('enforms_submit', 'enforms_nonce', false, false);
        $html .= '<input type="hidden" name="enf_page" value="' . esc_attr(self::current_url()) . '">';
        $html .= '<div class="enf-message" role="alert">' . ($errors ? '<p class="enf-notice is-error">' . esc_html__('Please check the fields marked in red.', 'enwebs-form-builder') . '</p>' : '') . '</div>';
        $html .= '<div class="enf-fields">';
        foreach ($form['fields'] as $field) {
            $value = isset($values[$field['id']]) ? $values[$field['id']] : null;
            $field_html = EnForms_Fields::render($field, $value, $uid);
            if (isset($errors[$field['id']])) {
                $field_html = str_replace('<div class="enf-error" role="alert"></div>', '<div class="enf-error" role="alert">' . esc_html($errors[$field['id']]) . '</div>', $field_html);
                $field_html = preg_replace('/class="enf-field /', 'class="enf-field has-error ', $field_html, 1);
            }
            $html .= $field_html;
        }
        $html .= '</div>';
        $html .= EnForms_Spam::fields();
        $html .= '<div class="enf-actions"><button type="submit" class="enf-submit"><span>' . esc_html($s['submit_text']) . '</span></button></div>';
        $html .= '</form></div>';
        /**
         * Filters the HTML of a form.
         *
         * @param string $html HTML.
         * @param array  $form Form.
         */
        return apply_filters('enforms_form_html', $html, $form);
    }

    private static function style($s) {
        return $s['accent'] ? ' style="--enf-accent: ' . esc_attr($s['accent']) . '"' : '';
    }

    public static function current_url() {
        $uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
        return home_url($uri);
    }

    /**
     * ?enforms_preview=ID: the form alone in the site's look (administrators only).
     */
    public static function preview() {
        if (empty($_GET['enforms_preview']) || !current_user_can('edit_pages')) {
            return;
        }
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'enforms_preview')) {
            wp_die(esc_html__('This preview link has expired. Open the preview again from the form builder.', 'enwebs-form-builder'), '', array('response' => 403));
        }
        $id = absint($_GET['enforms_preview']);
        $html = self::form($id, true);
        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <meta name="robots" content="noindex">
            <?php wp_head(); ?>
        </head>
        <body <?php body_class('enforms-preview'); ?>>
            <div style="max-width:760px;margin:48px auto;padding:0 20px">
                <p style="margin:0 0 24px;padding:10px 14px;border-radius:10px;background:#fff7ed;color:#9a3412;font:14px/1.5 -apple-system,Segoe UI,Roboto,sans-serif"><?php esc_html_e('Preview: only you can see this page. Entries sent from here are saved like any other.', 'enwebs-form-builder'); ?></p>
                <?php echo wp_kses($html, EnForms_Kses::ui()); ?>
            </div>
            <?php wp_footer(); ?>
        </body>
        </html>
        <?php
        exit;
    }
}
