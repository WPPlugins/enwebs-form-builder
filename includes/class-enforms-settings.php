<?php
/**
 * Global settings: CAPTCHA, default style and data options.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Settings {

    const OPTION = 'enforms_settings';

    public static function defaults() {
        return array(
            'captcha' => '',
            'turnstile_site' => '',
            'turnstile_secret' => '',
            'recaptcha_site' => '',
            'recaptcha_secret' => '',
            'recaptcha_v3_site' => '',
            'recaptcha_v3_secret' => '',
            'store_ip' => true,
            'delete_days' => 0,
        );
    }

    public static function all() {
        return array_merge(self::defaults(), (array) get_option(self::OPTION, array()));
    }

    public static function get($key) {
        $all = self::all();
        return isset($all[$key]) ? $all[$key] : null;
    }

    public static function save($input) {
        $old = self::all();
        $new = $old;
        $captcha = isset($input['captcha']) ? sanitize_key($input['captcha']) : '';
        $new['captcha'] = in_array($captcha, array('', 'turnstile', 'recaptcha', 'recaptcha_v3'), true) ? $captcha : '';
        foreach (array('turnstile_site', 'recaptcha_site', 'recaptcha_v3_site') as $key) {
            $new[$key] = isset($input[$key]) ? sanitize_text_field(trim($input[$key])) : '';
        }
        foreach (array('turnstile_secret', 'recaptcha_secret', 'recaptcha_v3_secret') as $key) {
            $value = isset($input[$key]) ? sanitize_text_field(trim($input[$key])) : '';
            if ($value !== '') {
                $new[$key] = $value;
            }
        }
        $new['store_ip'] = !empty($input['store_ip']);
        $new['delete_days'] = isset($input['delete_days']) ? min(3650, absint($input['delete_days'])) : 0;
        update_option(self::OPTION, $new, false);
        return $new;
    }
}
