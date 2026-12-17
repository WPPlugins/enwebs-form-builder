<?php
/**
 * Field types: definition, rendering, sanitizing, validation and display.
 * Add-ons add types with the enforms_field_types filter and the enforms_render_field /
 * enforms_sanitize_field / enforms_validate_field filters.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Fields {

    public static function groups() {
        /**
         * Filters the groups of the builder's field palette.
         *
         * @param array $groups Group key => label.
         */
        return (array) apply_filters('enforms_field_groups', array(
            'basic' => __('Basic fields', 'enwebs-form-builder'),
            'choice' => __('Choices', 'enwebs-form-builder'),
            'layout' => __('Layout', 'enwebs-form-builder'),
        ));
    }

    public static function types() {
        $types = array(
            'text' => array('label' => __('Text', 'enwebs-form-builder'), 'icon' => 'bi-input-cursor-text', 'group' => 'basic'),
            'email' => array('label' => __('Email', 'enwebs-form-builder'), 'icon' => 'bi-envelope', 'group' => 'basic'),
            'name' => array('label' => __('Name', 'enwebs-form-builder'), 'icon' => 'bi-person', 'group' => 'basic'),
            'phone' => array('label' => __('Phone', 'enwebs-form-builder'), 'icon' => 'bi-telephone', 'group' => 'basic'),
            'textarea' => array('label' => __('Paragraph', 'enwebs-form-builder'), 'icon' => 'bi-text-paragraph', 'group' => 'basic'),
            'number' => array('label' => __('Number', 'enwebs-form-builder'), 'icon' => 'bi-123', 'group' => 'basic'),
            'url' => array('label' => __('Website', 'enwebs-form-builder'), 'icon' => 'bi-link-45deg', 'group' => 'basic'),
            'date' => array('label' => __('Date', 'enwebs-form-builder'), 'icon' => 'bi-calendar-event', 'group' => 'basic'),
            'time' => array('label' => __('Time', 'enwebs-form-builder'), 'icon' => 'bi-clock', 'group' => 'basic'),
            'hidden' => array('label' => __('Hidden', 'enwebs-form-builder'), 'icon' => 'bi-eye-slash', 'group' => 'basic'),
            'select' => array('label' => __('Dropdown', 'enwebs-form-builder'), 'icon' => 'bi-menu-button-wide', 'group' => 'choice', 'options' => true),
            'radio' => array('label' => __('Single choice', 'enwebs-form-builder'), 'icon' => 'bi-ui-radios', 'group' => 'choice', 'options' => true),
            'checkbox' => array('label' => __('Multiple choice', 'enwebs-form-builder'), 'icon' => 'bi-ui-checks', 'group' => 'choice', 'options' => true),
            'consent' => array('label' => __('Consent', 'enwebs-form-builder'), 'icon' => 'bi-check2-square', 'group' => 'choice'),
            'heading' => array('label' => __('Heading', 'enwebs-form-builder'), 'icon' => 'bi-type-h2', 'group' => 'layout', 'layout' => true),
            'paragraph' => array('label' => __('Text block', 'enwebs-form-builder'), 'icon' => 'bi-justify-left', 'group' => 'layout', 'layout' => true),
            'divider' => array('label' => __('Divider', 'enwebs-form-builder'), 'icon' => 'bi-hr', 'group' => 'layout', 'layout' => true),
        );
        /**
         * Filters the field types of the builder.
         *
         * @param array $types Type key => array(label, icon, group, options?, layout?, pro?).
         */
        return (array) apply_filters('enforms_field_types', $types);
    }

    public static function is_layout($type) {
        $types = self::types();
        return !empty($types[$type]['layout']);
    }

    public static function options($field) {
        $out = array();
        foreach ((array) (isset($field['options']) ? $field['options'] : array()) as $opt) {
            $opt = trim((string) $opt);
            if ($opt !== '') {
                $out[] = $opt;
            }
        }
        return $out;
    }

    /* ------------------------------------------------------------------ Rendering */

    private static function attrs($pairs) {
        $out = '';
        foreach ($pairs as $k => $v) {
            if ($v === false || $v === null || $v === '') {
                continue;
            }
            $out .= $v === true ? ' ' . $k : ' ' . $k . '="' . esc_attr($v) . '"';
        }
        return $out;
    }

    /**
     * HTML of one field. $uid makes ids unique when a form appears twice on a page.
     */
    public static function render($field, $value, $uid) {
        $type = $field['type'];
        $id = $uid . '-' . $field['id'];
        $name = 'enf[' . $field['id'] . ']';
        $req = !empty($field['required']);
        $ph = isset($field['placeholder']) ? $field['placeholder'] : '';
        $width = isset($field['width']) && in_array($field['width'], array('half', 'third', 'two-thirds'), true) ? $field['width'] : 'full';
        $classes = 'enf-field enf-type-' . sanitize_html_class($type) . ' enf-w-' . $width . (!empty($field['css']) ? ' ' . implode(' ', array_map('sanitize_html_class', preg_split('/\s+/', $field['css']))) : '');
        $star = $req ? ' <span class="enf-req" aria-hidden="true">*</span>' : '';
        $help = !empty($field['help']) ? '<small class="enf-help" id="' . esc_attr($id) . '-help">' . esc_html($field['help']) . '</small>' : '';
        $described = !empty($field['help']) ? $id . '-help' : '';
        $label = isset($field['label']) ? $field['label'] : '';
        $hide_label = !empty($field['hide_label']) ? ' screen-reader-text' : '';

        /**
         * Filters the HTML of a field before the default rendering (add-on field types return their HTML here).
         *
         * @param string|null $html  Null to use the default rendering.
         * @param array       $field Field settings.
         * @param mixed       $value Current value.
         * @param string      $uid   Unique prefix for ids.
         */
        $custom = apply_filters('enforms_render_field', null, $field, $value, $uid);
        if ($custom !== null) {
            return $custom;
        }

        switch ($type) {
            case 'heading':
                return '<div class="enf-field enf-layout enf-w-full"><h3 class="enf-heading">' . esc_html($label) . '</h3>' . (!empty($field['help']) ? '<p class="enf-heading-sub">' . esc_html($field['help']) . '</p>' : '') . '</div>';
            case 'paragraph':
                return '<div class="enf-field enf-layout enf-w-full enf-paragraph">' . wp_kses_post(wpautop(isset($field['content']) ? $field['content'] : '')) . '</div>';
            case 'divider':
                return '<div class="enf-field enf-layout enf-w-full"><hr class="enf-divider"></div>';
            case 'hidden':
                return '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(self::dynamic_default($field)) . '">';
        }

        $base = array('id' => $id, 'name' => $name, 'required' => $req, 'aria-describedby' => $described, 'placeholder' => $ph);
        $value = $value === null ? self::dynamic_default($field) : $value;

        switch ($type) {
            case 'textarea':
                $control = '<textarea' . self::attrs($base + array('rows' => isset($field['rows']) ? max(2, (int) $field['rows']) : 4, 'maxlength' => !empty($field['max']) ? (int) $field['max'] : '')) . '>' . esc_textarea(is_string($value) ? $value : '') . '</textarea>';
                break;
            case 'select':
                $control = '<select' . self::attrs(array('id' => $id, 'name' => $name, 'required' => $req, 'aria-describedby' => $described)) . '><option value="">' . esc_html($ph !== '' ? $ph : __('Choose…', 'enwebs-form-builder')) . '</option>';
                foreach (self::options($field) as $opt) {
                    $control .= '<option value="' . esc_attr($opt) . '"' . selected($value, $opt, false) . '>' . esc_html($opt) . '</option>';
                }
                $control .= '</select>';
                break;
            case 'radio':
            case 'checkbox':
                $multi = $type === 'checkbox';
                $values = $multi ? (array) $value : array((string) $value);
                $control = '<div class="enf-choices' . (!empty($field['inline']) ? ' is-inline' : '') . '" role="' . ($multi ? 'group' : 'radiogroup') . '" aria-labelledby="' . esc_attr($id) . '-label">';
                foreach (self::options($field) as $i => $opt) {
                    $control .= '<label class="enf-choice"><input type="' . $type . '" name="' . esc_attr($name . ($multi ? '[]' : '')) . '" value="' . esc_attr($opt) . '"' . (in_array($opt, $values, true) ? ' checked' : '') . ($req && !$multi && $i === 0 ? ' required' : '') . '> <span>' . esc_html($opt) . '</span></label>';
                }
                $control .= '</div>';
                return '<fieldset class="' . esc_attr($classes) . '" data-field="' . esc_attr($field['id']) . '"' . ($req && $multi ? ' data-required-group="1"' : '') . '><legend class="enf-label' . $hide_label . '" id="' . esc_attr($id) . '-label">' . esc_html($label) . $star . '</legend>' . $control . $help . '<div class="enf-error" role="alert"></div></fieldset>';
            case 'consent':
                $text = isset($field['content']) && $field['content'] !== '' ? $field['content'] : $label;
                $control = '<label class="enf-choice enf-consent"><input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="1"' . ($value ? ' checked' : '') . ($req ? ' required' : '') . '> <span>' . wp_kses(self::link_markup($text), array('a' => array('href' => true, 'target' => true, 'rel' => true))) . $star . '</span></label>';
                return '<div class="' . esc_attr($classes) . '" data-field="' . esc_attr($field['id']) . '">' . $control . $help . '<div class="enf-error" role="alert"></div></div>';
            case 'name':
                $v = is_array($value) ? $value : array();
                if (isset($field['format']) && $field['format'] === 'single') {
                    $control = '<input type="text"' . self::attrs($base + array('value' => isset($v['full']) ? $v['full'] : '', 'name' => $name . '[full]', 'autocomplete' => 'name')) . '>';
                } else {
                    $control = '<div class="enf-name-row">'
                        . '<span><input type="text"' . self::attrs(array('id' => $id, 'name' => $name . '[first]', 'required' => $req, 'autocomplete' => 'given-name', 'value' => isset($v['first']) ? $v['first'] : '', 'aria-label' => __('First name', 'enwebs-form-builder'))) . '><small>' . esc_html__('First name', 'enwebs-form-builder') . '</small></span>'
                        . '<span><input type="text"' . self::attrs(array('name' => $name . '[last]', 'required' => $req, 'autocomplete' => 'family-name', 'value' => isset($v['last']) ? $v['last'] : '', 'aria-label' => __('Last name', 'enwebs-form-builder'))) . '><small>' . esc_html__('Last name', 'enwebs-form-builder') . '</small></span>'
                        . '</div>';
                }
                break;
            default:
                $html_types = array('email' => 'email', 'phone' => 'tel', 'number' => 'number', 'url' => 'url', 'date' => 'date', 'time' => 'time');
                $input_type = isset($html_types[$type]) ? $html_types[$type] : 'text';
                $extra = array('value' => is_scalar($value) ? (string) $value : '');
                if ($type === 'email') {
                    $extra['autocomplete'] = 'email';
                } elseif ($type === 'phone') {
                    $extra['autocomplete'] = 'tel';
                } elseif ($type === 'number') {
                    $extra['min'] = isset($field['min']) && $field['min'] !== '' ? $field['min'] : '';
                    $extra['max'] = isset($field['max']) && $field['max'] !== '' ? $field['max'] : '';
                    $extra['step'] = isset($field['step']) && $field['step'] !== '' ? $field['step'] : 'any';
                } elseif ($type === 'text' && !empty($field['max'])) {
                    $extra['maxlength'] = (int) $field['max'];
                }
                $control = '<input type="' . $input_type . '"' . self::attrs($base + $extra) . '>';
        }

        return '<div class="' . esc_attr($classes) . '" data-field="' . esc_attr($field['id']) . '">'
            . '<label class="enf-label' . $hide_label . '" for="' . esc_attr($id) . '">' . esc_html($label) . $star . '</label>'
            . $control . $help . '<div class="enf-error" role="alert"></div></div>';
    }

    /**
     * [text](https://…) becomes a link.
     */
    public static function link_markup($text) {
        $html = esc_html($text);
        return preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ($m) {
            return '<a href="' . esc_url(html_entity_decode($m[2])) . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>';
        }, $html);
    }

    /**
     * Default value with dynamic tags: {user_email}, {user_name}, {page_title}, {query:param}.
     */
    public static function dynamic_default($field) {
        $default = isset($field['default']) ? (string) $field['default'] : '';
        if ($default === '' || strpos($default, '{') === false) {
            return $default;
        }
        $user = wp_get_current_user();
        $map = array(
            '{user_email}' => $user->exists() ? $user->user_email : '',
            '{user_name}' => $user->exists() ? $user->display_name : '',
            '{user_id}' => $user->exists() ? (string) $user->ID : '',
            '{page_title}' => is_singular() ? get_the_title() : wp_get_document_title(),
            '{page_url}' => isset($_SERVER['REQUEST_URI']) ? home_url(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']))) : '',
        );
        $default = strtr($default, $map);
        return preg_replace_callback('/\{query:([a-z0-9_-]+)\}/i', function ($m) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- prefilling a form from the URL, sanitized.
            return isset($_GET[$m[1]]) ? sanitize_text_field(wp_unslash($_GET[$m[1]])) : '';
        }, $default);
    }

    /* ------------------------------------------------------------------ Values */

    public static function sanitize($field, $raw) {
        /**
         * Filters the sanitized value of a field (add-on field types handle theirs here).
         *
         * @param mixed|null $value Null to use the default sanitizing.
         * @param array      $field Field settings.
         * @param mixed      $raw   Raw submitted value.
         */
        $custom = apply_filters('enforms_sanitize_field', null, $field, $raw);
        if ($custom !== null) {
            return $custom;
        }
        switch ($field['type']) {
            case 'textarea':
                return sanitize_textarea_field(is_string($raw) ? $raw : '');
            case 'email':
                return sanitize_email(is_string($raw) ? $raw : '');
            case 'url':
                return esc_url_raw(is_string($raw) ? trim($raw) : '');
            case 'checkbox':
                return array_values(array_intersect(array_map('sanitize_text_field', (array) $raw), self::options($field)));
            case 'consent':
                return !empty($raw) ? '1' : '';
            case 'name':
                $raw = (array) $raw;
                $out = array();
                foreach (array('first', 'last', 'full') as $k) {
                    if (isset($raw[$k])) {
                        $out[$k] = sanitize_text_field($raw[$k]);
                    }
                }
                return $out;
            default:
                return sanitize_text_field(is_scalar($raw) ? (string) $raw : '');
        }
    }

    public static function is_empty($value) {
        if (is_array($value)) {
            return implode('', array_map('trim', array_map('strval', $value))) === '';
        }
        return trim((string) $value) === '';
    }

    /**
     * Error message, or '' when the value is valid.
     */
    public static function validate($field, $value) {
        /**
         * Filters the validation of a field.
         *
         * @param string|null $error Null to use the default validation, '' for valid.
         * @param array       $field Field settings.
         * @param mixed       $value Sanitized value.
         */
        $custom = apply_filters('enforms_validate_field', null, $field, $value);
        if ($custom !== null) {
            return (string) $custom;
        }
        if (self::is_empty($value)) {
            if (!empty($field['required'])) {
                return $field['type'] === 'consent' ? __('Please accept to continue.', 'enwebs-form-builder') : __('This field is required.', 'enwebs-form-builder');
            }
            return '';
        }
        switch ($field['type']) {
            case 'email':
                return is_email($value) ? '' : __('Enter a valid email address.', 'enwebs-form-builder');
            case 'url':
                return wp_http_validate_url($value) ? '' : __('Enter a valid web address, starting with https://', 'enwebs-form-builder');
            case 'number':
                if (!is_numeric($value)) {
                    return __('Enter a number.', 'enwebs-form-builder');
                }
                if (isset($field['min']) && $field['min'] !== '' && (float) $value < (float) $field['min']) {
                    /* translators: %s: minimum */
                    return sprintf(__('The minimum is %s.', 'enwebs-form-builder'), $field['min']);
                }
                if (isset($field['max']) && $field['max'] !== '' && (float) $value > (float) $field['max']) {
                    /* translators: %s: maximum */
                    return sprintf(__('The maximum is %s.', 'enwebs-form-builder'), $field['max']);
                }
                return '';
            case 'phone':
                return preg_match('/^[+()\d\s.\-]{6,25}$/', $value) ? '' : __('Enter a valid phone number.', 'enwebs-form-builder');
            case 'date':
                return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? '' : __('Enter a valid date.', 'enwebs-form-builder');
            case 'time':
                return preg_match('/^\d{2}:\d{2}$/', $value) ? '' : __('Enter a valid time.', 'enwebs-form-builder');
            case 'select':
            case 'radio':
                return in_array($value, self::options($field), true) ? '' : __('Choose one of the options.', 'enwebs-form-builder');
            case 'name':
                if (!empty($field['required']) && (!isset($field['format']) || $field['format'] !== 'single') && (empty($value['first']) || empty($value['last']))) {
                    return __('Enter your first and last name.', 'enwebs-form-builder');
                }
                return '';
            case 'text':
            case 'textarea':
                return (!empty($field['max']) && mb_strlen($value) > (int) $field['max']) ? sprintf(/* translators: %d: characters */ __('Use at most %d characters.', 'enwebs-form-builder'), (int) $field['max']) : '';
        }
        return '';
    }

    /**
     * Value as plain text (emails, CSV, entries list).
     */
    public static function to_text($field, $value) {
        if (is_array($value)) {
            if ($field['type'] === 'name') {
                $text = isset($value['full']) ? $value['full'] : trim((isset($value['first']) ? $value['first'] : '') . ' ' . (isset($value['last']) ? $value['last'] : ''));
            } else {
                $text = implode(', ', array_filter(array_map(function ($v) {
                    return is_scalar($v) ? (string) $v : '';
                }, $value), 'strlen'));
            }
        } elseif ($field['type'] === 'consent') {
            $text = $value ? __('Yes', 'enwebs-form-builder') : __('No', 'enwebs-form-builder');
        } else {
            $text = (string) $value;
        }
        /**
         * Filters how a value is shown as text (emails, CSV, entries).
         *
         * @param string $text  Text.
         * @param array  $field Field settings.
         * @param mixed  $value Value.
         */
        return (string) apply_filters('enforms_value_text', $text, $field, $value);
    }
}
