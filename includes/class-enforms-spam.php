<?php
/**
 * Spam protection: honeypot, minimum filling time and an optional CAPTCHA
 * (Cloudflare Turnstile or Google reCAPTCHA v2/v3).
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Spam {

    const MIN_SECONDS = 3;

    public static function captcha() {
        $s = EnForms_Settings::all();
        $map = array('turnstile' => 'turnstile', 'recaptcha' => 'recaptcha', 'recaptcha_v3' => 'recaptcha_v3');
        $p = isset($map[$s['captcha']]) ? $s['captcha'] : '';
        if ($p === '' || $s[$p . '_site'] === '' || $s[$p . '_secret'] === '') {
            return null;
        }
        return array('provider' => $p, 'site' => $s[$p . '_site'], 'secret' => $s[$p . '_secret']);
    }

    /**
     * Hidden fields placed in every form.
     */
    public static function fields() {
        $html = '<div class="enf-hp" aria-hidden="true"><label>' . esc_html__('Leave this field empty', 'enwebs-form-builder') . '<input type="text" name="enf_website" value="" tabindex="-1" autocomplete="off"></label></div>'
            . '<input type="hidden" name="enf_time" value="0">';
        $c = self::captcha();
        if ($c) {
            if ($c['provider'] === 'recaptcha_v3') {
                $html .= '<input type="hidden" name="g-recaptcha-response" class="enf-v3" value="">';
            } else {
                $html .= '<div class="enf-captcha" data-provider="' . esc_attr($c['provider']) . '" data-sitekey="' . esc_attr($c['site']) . '"></div>';
            }
        }
        return $html;
    }

    public static function enqueue() {
        $c = self::captcha();
        if (!$c) {
            return;
        }
        // Third-party CAPTCHA script, only when it is turned on in Enwebs Form Builder › Settings (see readme.txt › External services).
        if ($c['provider'] === 'turnstile') {
            wp_enqueue_script('enforms-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', array(), null, array('strategy' => 'defer')); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion, PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent -- CAPTCHA API, must load from the provider.
        } elseif ($c['provider'] === 'recaptcha') {
            wp_enqueue_script('enforms-recaptcha', 'https://www.google.com/recaptcha/api.js?render=explicit', array(), null, array('strategy' => 'defer')); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- versioned by the provider.
        } else {
            wp_enqueue_script('enforms-recaptcha', add_query_arg('render', rawurlencode($c['site']), 'https://www.google.com/recaptcha/api.js'), array(), null, array('strategy' => 'defer')); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- versioned by the provider.
        }
    }

    /**
     * True when the submission looks human, else a WP_Error. $js: sent with JavaScript.
     */
    public static function check($post, $js) {
        if (!empty($post['enf_website'])) {
            return new WP_Error('spam', __('Your message could not be sent.', 'enwebs-form-builder'));
        }
        if ($js && (int) (isset($post['enf_time']) ? $post['enf_time'] : 0) < self::MIN_SECONDS) {
            return new WP_Error('spam', __('That was very fast. Please wait a moment and try again.', 'enwebs-form-builder'));
        }
        $c = self::captcha();
        if (!$c) {
            return true;
        }
        $field = $c['provider'] === 'turnstile' ? 'cf-turnstile-response' : 'g-recaptcha-response';
        $token = isset($post[$field]) ? sanitize_text_field($post[$field]) : '';
        if ($token === '') {
            return new WP_Error('captcha', __('Please complete the security check.', 'enwebs-form-builder'));
        }
        $url = $c['provider'] === 'turnstile' ? 'https://challenges.cloudflare.com/turnstile/v0/siteverify' : 'https://www.google.com/recaptcha/api/siteverify'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- API endpoint, nothing is loaded in the browser.
        $response = wp_remote_post($url, array('timeout' => 10, 'body' => array('secret' => $c['secret'], 'response' => $token, 'remoteip' => self::ip())));
        $data = is_wp_error($response) ? null : json_decode(wp_remote_retrieve_body($response), true);
        $ok = is_array($data) && !empty($data['success']);
        if ($ok && $c['provider'] === 'recaptcha_v3') {
            $ok = isset($data['score']) && (float) $data['score'] >= 0.5;
        }
        return $ok ? true : new WP_Error('captcha', __('The security check failed. Please try again.', 'enwebs-form-builder'));
    }

    public static function ip() {
        return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    }
}
