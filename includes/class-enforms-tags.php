<?php
/**
 * Smart tags in emails and messages: {all_fields}, {field:id}, {form_name}, {site_name}…
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Tags {

    public static function list_tags() {
        return array(
            '{all_fields}' => __('Every answer', 'enwebs-form-builder'),
            '{field:ID}' => __('One answer (use the field ID)', 'enwebs-form-builder'),
            '{form_name}' => __('Form name', 'enwebs-form-builder'),
            '{site_name}' => __('Site name', 'enwebs-form-builder'),
            '{site_url}' => __('Site address', 'enwebs-form-builder'),
            '{admin_email}' => __('Administrator email', 'enwebs-form-builder'),
            '{date}' => __('Date and time', 'enwebs-form-builder'),
            '{page_url}' => __('Page of the form', 'enwebs-form-builder'),
            '{ip}' => __('Visitor IP', 'enwebs-form-builder'),
            '{entry_id}' => __('Entry number', 'enwebs-form-builder'),
            '{entry_url}' => __('Link to the entry', 'enwebs-form-builder'),
        );
    }

    /**
     * @param string $text   Text with tags.
     * @param array  $form   Form.
     * @param array  $values Field id => sanitized value.
     * @param array  $meta   entry_id, page_url, ip.
     * @param bool   $html   Output HTML (escape values, {all_fields} as a table).
     */
    public static function replace($text, $form, $values, $meta = array(), $html = false) {
        $esc = $html ? 'esc_html' : function ($v) {
            return $v;
        };
        $entry_id = isset($meta['entry_id']) ? (int) $meta['entry_id'] : 0;
        $map = array(
            '{form_name}' => $esc($form['title']),
            '{form_id}' => (string) $form['id'],
            '{site_name}' => $esc(wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)),
            '{site_url}' => $esc(home_url('/')),
            '{admin_email}' => $esc(get_option('admin_email')),
            '{date}' => $esc(wp_date(get_option('date_format') . ' ' . get_option('time_format'))),
            '{page_url}' => $esc(isset($meta['page_url']) ? $meta['page_url'] : ''),
            '{ip}' => $esc(isset($meta['ip']) ? $meta['ip'] : ''),
            '{entry_id}' => $entry_id ? (string) $entry_id : '',
            '{entry_url}' => $entry_id ? $esc(admin_url('admin.php?page=enforms-entries&entry=' . $entry_id)) : '',
        );
        if (strpos($text, '{all_fields}') !== false) {
            $map['{all_fields}'] = self::all_fields($form, $values, $html);
        }
        $text = strtr($text, $map);
        return preg_replace_callback('/\{field:([a-z0-9_]+)\}/', function ($m) use ($form, $values, $esc) {
            $field = EnForms_Forms::field($form, $m[1]);
            return ($field && isset($values[$m[1]])) ? $esc(EnForms_Fields::to_text($field, $values[$m[1]])) : '';
        }, $text);
    }

    public static function all_fields($form, $values, $html) {
        $rows = array();
        foreach (EnForms_Forms::input_fields($form) as $field) {
            if (!array_key_exists($field['id'], $values) || $field['type'] === 'hidden' && $values[$field['id']] === '') {
                continue;
            }
            $value = EnForms_Fields::to_text($field, $values[$field['id']]);
            $rows[] = array($field['label'] !== '' ? $field['label'] : $field['id'], $value !== '' ? $value : '—');
        }
        if (!$html) {
            return implode("\n", array_map(function ($r) {
                return $r[0] . ': ' . $r[1];
            }, $rows));
        }
        $out = '<table cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse">';
        foreach ($rows as $r) {
            $out .= '<tr><td style="padding:10px 0 2px;font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em">' . esc_html($r[0]) . '</td></tr>'
                . '<tr><td style="padding:0 0 10px;border-bottom:1px solid #eef0f3;font-size:15px;color:#0f172a">' . nl2br(esc_html($r[1])) . '</td></tr>';
        }
        return $out . '</table>';
    }
}
