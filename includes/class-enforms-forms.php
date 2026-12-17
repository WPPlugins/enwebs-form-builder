<?php
/**
 * Forms are stored as a private post type: title + fields and settings in post meta.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Forms {

    const TYPE = 'enform';
    const META = '_enforms_data';

    public static function init() {
        add_action('init', array(__CLASS__, 'register'));
    }

    public static function register() {
        register_post_type(self::TYPE, array(
            'labels' => array('name' => __('Forms', 'enwebs-form-builder'), 'singular_name' => __('Form', 'enwebs-form-builder')),
            'public' => false,
            'show_ui' => false,
            'show_in_rest' => false,
            'rewrite' => false,
            'query_var' => false,
            'supports' => array('title'),
            'capability_type' => 'page',
        ));
    }

    public static function default_settings() {
        return array(
            'submit_text' => __('Send', 'enwebs-form-builder'),
            'success_type' => 'message',
            'success_message' => __('Thank you! We received your message and will reply soon.', 'enwebs-form-builder'),
            'redirect_url' => '',
            'theme' => 'modern',
            'accent' => '',
            'store_entries' => true,
            'hide_form' => true,
            'notification' => array(
                'enabled' => true,
                'to' => '{admin_email}',
                'subject' => __('New entry: {form_name}', 'enwebs-form-builder'),
                'reply_to' => '',
                'from_name' => '',
                'message' => '{all_fields}',
            ),
            'confirmation' => array(
                'enabled' => false,
                'to' => '',
                'subject' => __('We received your message', 'enwebs-form-builder'),
                'message' => __("Hi,\n\nThank you for writing to us. This is a copy of what you sent:\n\n{all_fields}\n\n{site_name}", 'enwebs-form-builder'),
            ),
        );
    }

    /**
     * A form ready to use: id, title, fields, settings. Null when it does not exist.
     */
    public static function get($id) {
        $post = get_post((int) $id);
        if (!$post || $post->post_type !== self::TYPE || $post->post_status === 'trash') {
            return null;
        }
        $data = json_decode((string) get_post_meta($post->ID, self::META, true), true);
        $data = is_array($data) ? $data : array();
        $settings = isset($data['settings']) && is_array($data['settings']) ? $data['settings'] : array();
        $defaults = self::default_settings();
        foreach (array('notification', 'confirmation') as $k) {
            $settings[$k] = array_merge($defaults[$k], isset($settings[$k]) && is_array($settings[$k]) ? $settings[$k] : array());
        }
        return array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'status' => $post->post_status,
            'fields' => isset($data['fields']) && is_array($data['fields']) ? $data['fields'] : array(),
            'settings' => array_merge($defaults, $settings),
        );
    }

    public static function field($form, $field_id) {
        foreach ($form['fields'] as $field) {
            if ($field['id'] === $field_id) {
                return $field;
            }
        }
        return null;
    }

    /**
     * Fields that hold a value (not layout ones).
     */
    public static function input_fields($form) {
        return array_values(array_filter($form['fields'], function ($f) {
            return !EnForms_Fields::is_layout($f['type']);
        }));
    }

    /**
     * Create or update. Returns the form id or WP_Error.
     */
    public static function save($id, $title, $fields, $settings) {
        $title = sanitize_text_field($title);
        $data = array('fields' => self::sanitize_fields($fields), 'settings' => self::sanitize_settings($settings));
        $postarr = array(
            'post_type' => self::TYPE,
            'post_title' => $title !== '' ? $title : __('Untitled form', 'enwebs-form-builder'),
            'post_status' => 'publish',
        );
        if ($id && get_post_type($id) === self::TYPE) {
            $postarr['ID'] = (int) $id;
            $id = wp_update_post($postarr, true);
        } else {
            $id = wp_insert_post($postarr, true);
        }
        if (is_wp_error($id)) {
            return $id;
        }
        update_post_meta($id, self::META, wp_slash(wp_json_encode($data)));
        return (int) $id;
    }

    public static function sanitize_fields($fields) {
        $types = EnForms_Fields::types();
        $clean = array();
        $seen = array();
        foreach ((array) $fields as $f) {
            if (!is_array($f) || empty($f['type']) || !isset($types[$f['type']])) {
                continue;
            }
            $id = isset($f['id']) ? sanitize_key($f['id']) : '';
            if ($id === '' || isset($seen[$id])) {
                $id = 'f' . strtolower(wp_generate_password(6, false, false));
            }
            $seen[$id] = true;
            $item = array(
                'id' => $id,
                'type' => $f['type'],
                'label' => isset($f['label']) ? sanitize_text_field($f['label']) : '',
                'placeholder' => isset($f['placeholder']) ? sanitize_text_field($f['placeholder']) : '',
                'help' => isset($f['help']) ? sanitize_text_field($f['help']) : '',
                'required' => !empty($f['required']),
                'width' => isset($f['width']) && in_array($f['width'], array('full', 'half', 'third', 'two-thirds'), true) ? $f['width'] : 'full',
                'default' => isset($f['default']) ? sanitize_text_field($f['default']) : '',
                'css' => isset($f['css']) ? sanitize_text_field($f['css']) : '',
                'hide_label' => !empty($f['hide_label']),
            );
            if (!empty($types[$f['type']]['options'])) {
                $item['options'] = array_values(array_filter(array_map('sanitize_text_field', (array) (isset($f['options']) ? $f['options'] : array())), 'strlen'));
                $item['inline'] = !empty($f['inline']);
            }
            if (in_array($f['type'], array('paragraph', 'consent'), true)) {
                $item['content'] = isset($f['content']) ? wp_kses_post($f['content']) : '';
            }
            if (in_array($f['type'], array('number', 'text', 'textarea'), true)) {
                foreach (array('min', 'max', 'step') as $k) {
                    $item[$k] = isset($f[$k]) && $f[$k] !== '' && is_numeric($f[$k]) ? $f[$k] + 0 : '';
                }
            }
            if ($f['type'] === 'textarea') {
                $item['rows'] = isset($f['rows']) ? max(2, min(20, absint($f['rows']))) : 4;
            }
            if ($f['type'] === 'name') {
                $item['format'] = isset($f['format']) && $f['format'] === 'single' ? 'single' : 'first_last';
            }
            /**
             * Filters a field's settings when a form is saved (add-ons keep their own keys here).
             *
             * @param array $item Clean settings.
             * @param array $f    Raw settings.
             */
            $clean[] = (array) apply_filters('enforms_sanitize_field_settings', $item, $f);
        }
        return $clean;
    }

    public static function sanitize_settings($s) {
        $d = self::default_settings();
        $s = is_array($s) ? $s : array();
        $out = array(
            'submit_text' => isset($s['submit_text']) && trim($s['submit_text']) !== '' ? sanitize_text_field($s['submit_text']) : $d['submit_text'],
            'success_type' => isset($s['success_type']) && $s['success_type'] === 'redirect' ? 'redirect' : 'message',
            'success_message' => isset($s['success_message']) ? wp_kses_post($s['success_message']) : $d['success_message'],
            'redirect_url' => isset($s['redirect_url']) ? esc_url_raw($s['redirect_url']) : '',
            'theme' => isset($s['theme']) && array_key_exists($s['theme'], EnForms_Render::themes()) ? $s['theme'] : 'modern',
            'accent' => isset($s['accent']) ? (string) sanitize_hex_color($s['accent']) : '',
            'store_entries' => !empty($s['store_entries']),
            'hide_form' => !empty($s['hide_form']),
        );
        $n = isset($s['notification']) && is_array($s['notification']) ? $s['notification'] : array();
        $out['notification'] = array(
            'enabled' => !empty($n['enabled']),
            'to' => isset($n['to']) ? sanitize_text_field($n['to']) : $d['notification']['to'],
            'subject' => isset($n['subject']) ? sanitize_text_field($n['subject']) : $d['notification']['subject'],
            'reply_to' => isset($n['reply_to']) ? sanitize_key($n['reply_to']) : '',
            'from_name' => isset($n['from_name']) ? sanitize_text_field($n['from_name']) : '',
            'message' => isset($n['message']) ? sanitize_textarea_field($n['message']) : '{all_fields}',
        );
        $c = isset($s['confirmation']) && is_array($s['confirmation']) ? $s['confirmation'] : array();
        $out['confirmation'] = array(
            'enabled' => !empty($c['enabled']),
            'to' => isset($c['to']) ? sanitize_key($c['to']) : '',
            'subject' => isset($c['subject']) ? sanitize_text_field($c['subject']) : $d['confirmation']['subject'],
            'message' => isset($c['message']) ? sanitize_textarea_field($c['message']) : $d['confirmation']['message'],
        );
        /**
         * Filters a form's settings when it is saved (add-ons keep their own keys here).
         *
         * @param array $out Clean settings.
         * @param array $s   Raw settings.
         */
        return (array) apply_filters('enforms_sanitize_form_settings', $out, $s);
    }

    public static function duplicate($id) {
        $form = self::get($id);
        if (!$form) {
            return 0;
        }
        /* translators: %s: form name */
        return self::save(0, sprintf(__('%s (copy)', 'enwebs-form-builder'), $form['title']), $form['fields'], $form['settings']);
    }

    /**
     * All forms, newest first.
     */
    public static function all() {
        return get_posts(array('post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC'));
    }
}
