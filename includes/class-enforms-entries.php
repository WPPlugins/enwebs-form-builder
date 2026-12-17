<?php
/**
 * Entries: every submission with its answers (labels kept as they were), page and status.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Entries {

    const DB_VERSION = '1';

    public static function init() {
        add_action('admin_init', array(__CLASS__, 'maybe_install'));
        add_action('enforms_cleanup', array(__CLASS__, 'cleanup'));
        // Scheduling reads every plugin's cron schedules, whose labels are translated: wait for init.
        $schedule = static function () {
            if (!wp_next_scheduled('enforms_cleanup')) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'enforms_cleanup');
            }
        };
        if (did_action('init')) {
            $schedule();
        } else {
            add_action('init', $schedule);
        }
    }

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'enforms_entries';
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        dbDelta('CREATE TABLE ' . self::table() . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            status varchar(20) NOT NULL DEFAULT 'unread',
            starred tinyint(1) NOT NULL DEFAULT 0,
            data longtext NULL,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            ip varchar(64) NOT NULL DEFAULT '',
            user_agent varchar(255) NOT NULL DEFAULT '',
            page_url varchar(500) NOT NULL DEFAULT '',
            notes longtext NULL,
            PRIMARY KEY  (id),
            KEY form_id (form_id),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset;");
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', self::table())) === self::table()) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            update_option('enforms_db', self::DB_VERSION, false);
        }
    }

    public static function maybe_install() {
        if (get_option('enforms_db') !== self::DB_VERSION) {
            self::install();
        }
    }

    /**
     * Store a submission. $values: field id => value.
     */
    public static function add($form, $values, $meta) {
        global $wpdb;
        $rows = array();
        foreach (EnForms_Forms::input_fields($form) as $field) {
            if (array_key_exists($field['id'], $values)) {
                $rows[] = array('id' => $field['id'], 'label' => $field['label'], 'type' => $field['type'], 'value' => $values[$field['id']]);
            }
        }
        $wpdb->insert(self::table(), array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            'form_id' => (int) $form['id'],
            'created_at' => current_time('mysql'),
            'status' => isset($meta['status']) ? $meta['status'] : 'unread',
            'data' => wp_json_encode($rows),
            'user_id' => get_current_user_id(),
            'ip' => EnForms_Settings::get('store_ip') ? (isset($meta['ip']) ? $meta['ip'] : '') : '',
            'user_agent' => isset($meta['user_agent']) ? mb_substr($meta['user_agent'], 0, 250) : '',
            'page_url' => isset($meta['page_url']) ? mb_substr($meta['page_url'], 0, 490) : '',
        ));
        return (int) $wpdb->insert_id;
    }

    public static function get($id) {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', self::table(), $id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ($row) {
            $row->fields = self::decode($row);
        }
        return $row;
    }

    /**
     * Stored answers, each completed with the current settings of its field
     * (unit, stars, options…) while the stored label, type and value are kept.
     */
    private static function decode($row) {
        static $forms = array();
        $fields = json_decode((string) $row->data, true);
        if (!is_array($fields)) {
            return array();
        }
        $form_id = (int) $row->form_id;
        if (!array_key_exists($form_id, $forms)) {
            $forms[$form_id] = EnForms_Forms::get($form_id);
        }
        foreach ($fields as $i => $f) {
            $def = $forms[$form_id] && isset($f['id']) ? EnForms_Forms::field($forms[$form_id], $f['id']) : null;
            if ($def && isset($f['type']) && $def['type'] === $f['type']) {
                $fields[$i] = array_merge($def, $f);
            }
        }
        return $fields;
    }

    /**
     * Page of entries. $args: form_id, status (unread/read/starred/spam/''), search, page, per_page.
     */
    public static function query($args) {
        global $wpdb;
        $a = wp_parse_args($args, array('form_id' => 0, 'status' => '', 'search' => '', 'page' => 1, 'per_page' => 20));
        $form = (int) $a['form_id'];
        $status = in_array($a['status'], array('unread', 'read', 'spam'), true) ? $a['status'] : '';
        $starred = $a['status'] === 'starred' ? 1 : 0;
        $search = (string) $a['search'];
        $like = '%' . $wpdb->esc_like($search) . '%';
        // Spam only shows when asked for.
        $not_spam = $status === 'spam' ? '' : 'spam';
        $limit = (int) $a['per_page'];
        $offset = max(0, ((int) $a['page'] - 1) * $limit);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $total = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM %i WHERE (%d = 0 OR form_id = %d) AND (%s = '' OR status = %s) AND status <> %s AND (%d = 0 OR starred = 1) AND (%s = '' OR data LIKE %s)",
            self::table(), $form, $form, $status, $status, $not_spam, $starred, $search, $like
        ));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM %i WHERE (%d = 0 OR form_id = %d) AND (%s = '' OR status = %s) AND status <> %s AND (%d = 0 OR starred = 1) AND (%s = '' OR data LIKE %s) ORDER BY id DESC LIMIT %d OFFSET %d",
            self::table(), $form, $form, $status, $status, $not_spam, $starred, $search, $like, $limit, $offset
        ));
        foreach ($rows as $row) {
            $row->fields = self::decode($row);
        }
        return array('rows' => $rows, 'total' => $total);
    }

    /**
     * Entry counts per form: form id => array(total, unread).
     */
    public static function counts() {
        global $wpdb;
        $out = array();
        foreach ($wpdb->get_results($wpdb->prepare('SELECT form_id, COUNT(*) total, SUM(status = %s) unread FROM %i WHERE status <> %s GROUP BY form_id', 'unread', self::table(), 'spam')) as $r) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $out[(int) $r->form_id] = array('total' => (int) $r->total, 'unread' => (int) $r->unread);
        }
        return $out;
    }

    public static function unread_total() {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status = %s', self::table(), 'unread')); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }

    public static function update($id, $data) {
        global $wpdb;
        $allowed = array_intersect_key($data, array('status' => 1, 'starred' => 1, 'notes' => 1));
        if ($allowed) {
            $wpdb->update(self::table(), $allowed, array('id' => (int) $id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        }
    }

    public static function delete($ids) {
        global $wpdb;
        foreach ((array) $ids as $id) {
            $row = self::get((int) $id);
            if (!$row) {
                continue;
            }
            /**
             * Fires before an entry is deleted (add-ons remove uploaded files).
             *
             * @param object $row Entry with its fields.
             */
            do_action('enforms_delete_entry', $row);
            $wpdb->delete(self::table(), array('id' => (int) $id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        }
    }

    public static function delete_for_form($form_id) {
        global $wpdb;
        self::delete($wpdb->get_col($wpdb->prepare('SELECT id FROM %i WHERE form_id = %d', self::table(), $form_id))); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }

    public static function cleanup() {
        $days = (int) EnForms_Settings::get('delete_days');
        if ($days <= 0) {
            return;
        }
        global $wpdb;
        self::delete($wpdb->get_col($wpdb->prepare('SELECT id FROM %i WHERE created_at < %s LIMIT 500', self::table(), wp_date('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS)))); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }

    /**
     * Stream a CSV of the entries of a form.
     */
    public static function export($form_id) {
        $form = EnForms_Forms::get($form_id);
        $result = self::query(array('form_id' => $form_id, 'page' => 1, 'per_page' => 100000));
        $columns = array();
        if ($form) {
            foreach (EnForms_Forms::input_fields($form) as $f) {
                $columns[$f['id']] = $f;
            }
        }
        foreach ($result['rows'] as $row) {
            foreach ($row->fields as $f) {
                if (!isset($columns[$f['id']])) {
                    $columns[$f['id']] = $f;
                }
            }
        }
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name(($form ? $form['title'] : 'entries') . '-' . gmdate('Y-m-d')) . '.csv"');
        $out = fopen('php://output', 'w'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming the download.
        fwrite($out, "\xEF\xBB\xBF"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for spreadsheets.
        $head = array(__('Entry', 'enwebs-form-builder'), __('Date', 'enwebs-form-builder'));
        foreach ($columns as $c) {
            $head[] = $c['label'] !== '' ? $c['label'] : $c['id'];
        }
        $head[] = __('Page', 'enwebs-form-builder');
        fputcsv($out, $head);
        foreach ($result['rows'] as $row) {
            $by = array();
            foreach ($row->fields as $f) {
                $by[$f['id']] = $f;
            }
            $line = array($row->id, $row->created_at);
            foreach ($columns as $id => $c) {
                $line[] = isset($by[$id]) ? self::csv_safe(EnForms_Fields::to_text($by[$id], $by[$id]['value'])) : '';
            }
            $line[] = $row->page_url;
            fputcsv($out, $line);
        }
        fclose($out); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    /**
     * Stop spreadsheets from running formulas typed by visitors.
     */
    private static function csv_safe($value) {
        $value = (string) $value;
        // Plain numbers like phone numbers (+1 809 555 1234) are safe.
        if (preg_match('/^[+\-][\d\s().\-]+$/', $value)) {
            return $value;
        }
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
