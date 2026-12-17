<?php
/**
 * Admin: forms list, templates, builder, entries, settings and help.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Admin {

    const PRO_URL = 'https://dev.xcodevs.com/products/enwebs-pro';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('wp_ajax_enforms_save_form', array(__CLASS__, 'ajax_save'));
        foreach (array('create', 'duplicate', 'delete', 'entries_bulk', 'entry_update', 'export', 'save_settings') as $action) {
            add_action('admin_post_enforms_' . $action, array(__CLASS__, 'handle_' . $action));
        }
        add_filter('plugin_action_links_' . plugin_basename(ENFORMS_FILE), array(__CLASS__, 'action_links'));
        add_filter('submenu_file', array(__CLASS__, 'submenu_file'));
        add_filter('parent_file', array(__CLASS__, 'parent_file'));
        add_action('admin_head', array(__CLASS__, 'unlist_builder'));
    }

    public static function url($page = 'enforms', $args = array()) {
        return add_query_arg($args, admin_url('admin.php?page=' . $page));
    }

    public static function crown() {
        return ' <svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" style="vertical-align:-1px;color:#f5b301"><path fill="currentColor" d="M2.5 7.5l5 4.2L12 4l4.5 7.7 5-4.2-2 11H4.5z M4.6 20h14.8v1.8H4.6z"/></svg>';
    }

    public static function pro_screens() {
        if (defined('ENWEBS_PRO_VERSION')) {
            return array();
        }
        return array(
            'enforms-logic' => array(
                'menu' => __('Logic & steps', 'enwebs-form-builder'),
                'icon' => 'bi-diagram-3',
                'title' => __('Smarter forms', 'enwebs-form-builder'),
                'points' => array(
                    __('Conditional logic: show or hide fields depending on the answers', 'enwebs-form-builder'),
                    __('Multi-step forms with a progress bar', 'enwebs-form-builder'),
                    __('File uploads, star rating, signature and address fields', 'enwebs-form-builder'),
                    __('Close a form on a date or after a number of entries', 'enwebs-form-builder'),
                ),
                'tiles' => array(__('If… then…', 'enwebs-form-builder'), __('Step 1 of 3', 'enwebs-form-builder'), __('File upload', 'enwebs-form-builder'), __('Rating', 'enwebs-form-builder')),
            ),
            'enforms-integrations' => array(
                'menu' => __('Integrations', 'enwebs-form-builder'),
                'icon' => 'bi-plug',
                'title' => __('Send entries to your tools', 'enwebs-form-builder'),
                'points' => array(
                    __('Webhooks for Zapier, Make and n8n', 'enwebs-form-builder'),
                    __('Mailchimp, Brevo and other email lists', 'enwebs-form-builder'),
                    __('Entry statistics and conversion per form', 'enwebs-form-builder'),
                ),
                'tiles' => array('Webhooks', 'Mailchimp', 'Brevo', __('Statistics', 'enwebs-form-builder')),
            ),
            'enforms-enwebs-pro' => array(
                'menu' => 'Enwebs Suite Pro',
                'icon' => 'bi-gem',
                'title' => __('One license, every Pro feature', 'enwebs-form-builder'),
                'points' => array(
                    __('Enwebs Form Builder: conditional logic, steps, uploads and integrations', 'enwebs-form-builder'),
                    __('EnMail, EnMigrate, EnLogin and EnAdmin UI Pro features', 'enwebs-form-builder'),
                    __('Automatic updates and priority support', 'enwebs-form-builder'),
                ),
                'tiles' => array('Enwebs Form Builder', 'EnMail SMTP', 'EnMigrate Pro', 'EnLogin Variants'),
            ),
        );
    }

    public static function menu() {
        $unread = EnForms_Entries::unread_total();
        $bubble = $unread ? ' <span class="awaiting-mod">' . (int) $unread . '</span>' : '';
        add_menu_page(__('Enwebs Form Builder', 'enwebs-form-builder'), __('Form Builder', 'enwebs-form-builder') . $bubble, 'edit_pages', 'enforms', array(__CLASS__, 'render_forms'), 'dashicons-feedback');
        add_submenu_page('enforms', __('All forms', 'enwebs-form-builder'), __('All forms', 'enwebs-form-builder'), 'edit_pages', 'enforms', array(__CLASS__, 'render_forms'));
        add_submenu_page('enforms', __('Add new', 'enwebs-form-builder'), __('Add new', 'enwebs-form-builder'), 'edit_pages', 'enforms-new', array(__CLASS__, 'render_new'));
        add_submenu_page('enforms', __('Entries', 'enwebs-form-builder'), __('Entries', 'enwebs-form-builder') . $bubble, 'edit_pages', 'enforms-entries', array(__CLASS__, 'render_entries'));
        // Hidden page (reached from the forms list): registered under options.php so it has no menu item.
        add_submenu_page('options.php', __('Edit form', 'enwebs-form-builder'), __('Edit form', 'enwebs-form-builder'), 'edit_pages', 'enforms-edit', array(__CLASS__, 'render_builder'));
        foreach (self::pro_screens() as $slug => $screen) {
            add_submenu_page('enforms', $screen['title'], $screen['menu'] . self::crown(), 'edit_pages', $slug, array(__CLASS__, 'render_teaser'));
        }
        add_submenu_page('enforms', __('Settings', 'enwebs-form-builder'), __('Settings', 'enwebs-form-builder'), 'manage_options', 'enforms-settings', array(__CLASS__, 'render_settings'));
        add_submenu_page('enforms', __('Help', 'enwebs-form-builder'), __('Help', 'enwebs-form-builder'), 'edit_pages', 'enforms-help', array(__CLASS__, 'render_help'));
    }

    /**
     * The access check is done by now: drop the hidden builder entry so core
     * does not reset the highlighted parent back to options.php.
     */
    public static function unlist_builder() {
        remove_submenu_page('options.php', 'enforms-edit');
    }

    public static function parent_file($file) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- menu highlight only.
        return (isset($_GET['page']) && $_GET['page'] === 'enforms-edit') ? 'enforms' : $file;
    }

    /**
     * Keep "All forms" highlighted while editing a form.
     */
    public static function submenu_file($file) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- menu highlight only.
        return (isset($_GET['page']) && $_GET['page'] === 'enforms-edit') ? 'enforms' : $file;
    }

    public static function action_links($links) {
        array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Forms', 'enwebs-form-builder') . '</a>');
        $links[] = '<a href="https://docs.xcodevs.com/enwebs-form-builder" target="_blank" rel="noopener noreferrer">' . esc_html__('Docs', 'enwebs-form-builder') . '</a>';
        return $links;
    }

    public static function enqueue($hook) {
        if (strpos((string) $hook, 'enforms') === false) {
            return;
        }
        wp_enqueue_style('enforms-icons', ENFORMS_URL . 'assets/vendor/bootstrap-icons/bootstrap-icons.min.css', array(), '1.11.3');
        wp_enqueue_style('enforms-admin', ENFORMS_URL . 'assets/css/admin.css', array('enforms-icons'), enforms_asset_ver('assets/css/admin.css'));
        wp_enqueue_script('enforms-admin', ENFORMS_URL . 'assets/js/admin.js', array('jquery'), enforms_asset_ver('assets/js/admin.js'), true);
        wp_localize_script('enforms-admin', 'enforms_admin_vars', array(
            'i18n' => array(
                'copied' => __('Copied!', 'enwebs-form-builder'),
                'confirmDelete' => __('Delete this form and all its entries? This cannot be undone.', 'enwebs-form-builder'),
                'confirmEntries' => __('Apply to the selected entries?', 'enwebs-form-builder'),
            ),
        ));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing.
        if (isset($_GET['page']) && $_GET['page'] === 'enforms-edit') {
            self::enqueue_builder();
        }
    }

    private static function enqueue_builder() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing.
        $form = EnForms_Forms::get(isset($_GET['form']) ? absint($_GET['form']) : 0);
        if (!$form) {
            return;
        }
        wp_enqueue_style('enforms-front', ENFORMS_URL . 'assets/css/front.css', array(), enforms_asset_ver('assets/css/front.css'));
        wp_enqueue_style('enforms-builder', ENFORMS_URL . 'assets/css/builder.css', array('enforms-admin', 'enforms-front'), enforms_asset_ver('assets/css/builder.css'));
        wp_enqueue_script('enforms-builder', ENFORMS_URL . 'assets/js/builder.js', array('jquery', 'jquery-ui-sortable', 'jquery-ui-draggable'), enforms_asset_ver('assets/js/builder.js'), true);
        $types = EnForms_Fields::types();
        wp_localize_script('enforms-builder', 'enforms_builder_vars', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('enforms_save_form'),
            'form' => $form,
            'types' => $types,
            'groups' => EnForms_Fields::groups(),
            'themes' => EnForms_Render::themes(),
            'tags' => EnForms_Tags::list_tags(),
            'previewUrl' => add_query_arg(array('enforms_preview' => $form['id'], '_wpnonce' => wp_create_nonce('enforms_preview')), home_url('/')),
            'proUrl' => defined('ENWEBS_PRO_VERSION') ? '' : self::url('enforms-logic'),
            'i18n' => array(
                'saved' => __('Saved', 'enwebs-form-builder'),
                'saving' => __('Saving…', 'enwebs-form-builder'),
                'error' => __('The form could not be saved.', 'enwebs-form-builder'),
                'unsaved' => __('You have unsaved changes.', 'enwebs-form-builder'),
                'empty' => __('Drag fields here, or click them on the left.', 'enwebs-form-builder'),
                'field' => __('Field', 'enwebs-form-builder'),
                'form' => __('Form', 'enwebs-form-builder'),
                'emails' => __('Emails', 'enwebs-form-builder'),
                'chooseField' => __('Click a field in the form to edit it.', 'enwebs-form-builder'),
                'label' => __('Label', 'enwebs-form-builder'),
                'placeholder' => __('Placeholder', 'enwebs-form-builder'),
                'help' => __('Help text', 'enwebs-form-builder'),
                'required' => __('Required', 'enwebs-form-builder'),
                'hideLabel' => __('Hide the label', 'enwebs-form-builder'),
                'width' => __('Width', 'enwebs-form-builder'),
                'full' => __('Full', 'enwebs-form-builder'),
                'half' => __('Half', 'enwebs-form-builder'),
                'third' => __('Third', 'enwebs-form-builder'),
                'twoThirds' => __('Two thirds', 'enwebs-form-builder'),
                'options' => __('Options (one per line)', 'enwebs-form-builder'),
                'option' => __('Option', 'enwebs-form-builder'),
                'inline' => __('Show options side by side', 'enwebs-form-builder'),
                'defaultValue' => __('Default value', 'enwebs-form-builder'),
                'defaultHelp' => __('Also {user_email}, {user_name}, {page_title}, {page_url} or {query:param}.', 'enwebs-form-builder'),
                'css' => __('CSS classes', 'enwebs-form-builder'),
                'content' => __('Text', 'enwebs-form-builder'),
                'consentHelp' => __('Links: [text](https://…)', 'enwebs-form-builder'),
                'min' => __('Minimum', 'enwebs-form-builder'),
                'max' => __('Maximum', 'enwebs-form-builder'),
                'maxChars' => __('Maximum characters', 'enwebs-form-builder'),
                'rows' => __('Rows', 'enwebs-form-builder'),
                'nameFormat' => __('Format', 'enwebs-form-builder'),
                'firstLast' => __('First and last name', 'enwebs-form-builder'),
                'single' => __('A single field', 'enwebs-form-builder'),
                'fieldId' => __('Field ID', 'enwebs-form-builder'),
                'duplicate' => __('Duplicate', 'enwebs-form-builder'),
                'remove' => __('Delete', 'enwebs-form-builder'),
                'submitText' => __('Button text', 'enwebs-form-builder'),
                'afterSubmit' => __('After sending', 'enwebs-form-builder'),
                'showMessage' => __('Show a message', 'enwebs-form-builder'),
                'redirect' => __('Go to a page', 'enwebs-form-builder'),
                'message' => __('Message', 'enwebs-form-builder'),
                'redirectUrl' => __('Page address', 'enwebs-form-builder'),
                'hideForm' => __('Hide the form after sending', 'enwebs-form-builder'),
                'style' => __('Style', 'enwebs-form-builder'),
                'accent' => __('Accent color', 'enwebs-form-builder'),
                'storeEntries' => __('Save entries in the dashboard', 'enwebs-form-builder'),
                'notification' => __('Email to you', 'enwebs-form-builder'),
                'notificationOn' => __('Send me an email for each entry', 'enwebs-form-builder'),
                'sendTo' => __('Send to', 'enwebs-form-builder'),
                'subject' => __('Subject', 'enwebs-form-builder'),
                'replyTo' => __('Reply-To (email field)', 'enwebs-form-builder'),
                'none' => __('None', 'enwebs-form-builder'),
                'fromName' => __('From name', 'enwebs-form-builder'),
                'confirmation' => __('Auto-reply to the visitor', 'enwebs-form-builder'),
                'confirmationOn' => __('Send a copy to the person who fills in the form', 'enwebs-form-builder'),
                'toField' => __('Their email field', 'enwebs-form-builder'),
                'tags' => __('Smart tags', 'enwebs-form-builder'),
                'yes' => __('Yes', 'enwebs-form-builder'),
                'choose' => __('Choose…', 'enwebs-form-builder'),
                'firstName' => __('First name', 'enwebs-form-builder'),
                'lastName' => __('Last name', 'enwebs-form-builder'),
                'proFields' => __('Need conditional logic, steps or file uploads?', 'enwebs-form-builder'),
                'proLink' => __('See Enwebs Suite Pro', 'enwebs-form-builder'),
            ),
        ));
    }

    /* ------------------------------------------------------------------ Shared parts */

    public static function header($title, $text, $icon, $pro = false, $actions = '') {
        ?>
        <div class="enfa-hero">
            <div>
                <h1><i class="bi <?php echo esc_attr($icon); ?>"></i> <?php echo esc_html($title); ?><?php if ($pro) : ?> <span class="enfa-pro-pill">Pro</span><?php endif; ?></h1>
                <p><?php echo esc_html($text); ?></p>
            </div>
            <?php echo wp_kses($actions, EnForms_Kses::ui()); ?>
            <?php self::nav(); ?>
        </div>
        <?php
    }

    /**
     * Tabs inside the header with every screen of the plugin's menu (also the Pro ones).
     */
    public static function nav() {
        global $submenu;
        if (empty($submenu['enforms'])) {
            return;
        }
        $icons = array('enforms' => 'bi-ui-checks-grid', 'enforms-new' => 'bi-plus-circle', 'enforms-entries' => 'bi-inbox', 'enforms-stats' => 'bi-graph-up-arrow', 'enforms-integrations' => 'bi-plug', 'enforms-logic' => 'bi-diagram-3', 'enforms-settings' => 'bi-gear', 'enforms-help' => 'bi-life-preserver', 'enforms-enwebs-pro' => 'bi-gem');
        $current = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- menu highlight only.
        echo '<nav class="enfa-tabs" aria-label="' . esc_attr__('Enwebs Form Builder sections', 'enwebs-form-builder') . '">';
        foreach ($submenu['enforms'] as $item) {
            if (!current_user_can($item[1])) {
                continue;
            }
            $raw = (string) $item[0];
            $count = preg_match('#awaiting-mod[^>]*>\s*(\d+)#', $raw, $m) ? (int) $m[1] : 0;
            $label = trim(wp_strip_all_tags(preg_replace('#<span class="(awaiting-mod|update-plugins)[^"]*">.*?</span>#s', '', $raw)));
            $crown = strpos($raw, '<svg') !== false;
            $active = $item[2] === $current;
            echo '<a href="' . esc_url(admin_url('admin.php?page=' . $item[2])) . '"' . ($active ? ' class="is-active" aria-current="page"' : '') . '>'
                . '<i class="bi ' . esc_attr(isset($icons[$item[2]]) ? $icons[$item[2]] : 'bi-dot') . '"></i> ' . esc_html($label)
                . ($count ? ' <span class="enfa-tab-count">' . (int) $count . '</span>' : '')
                . ($crown ? self::crown() : '')
                . '</a>';
        }
        echo '</nav>';
    }

    public static function footer() {
        ?>
        <footer class="enfa-footer">
            <p>&copy; <?php echo esc_html(gmdate('Y')); ?> <strong>Enwebs Form Builder</strong> | Enwebs Estudios v<?php echo esc_html(ENFORMS_VERSION); ?></p>
            <p><a href="<?php echo esc_url(self::url('enforms-help')); ?>"><?php esc_html_e('Help', 'enwebs-form-builder'); ?></a> <span>|</span> <a href="https://enwebs.net/free-tools/enwebs-form-builder" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Plugin website', 'enwebs-form-builder'); ?></a></p>
        </footer>
        <?php
    }

    public static function notice() {
        $key = 'enforms_notice_' . get_current_user_id();
        $notice = get_transient($key);
        if ($notice) {
            delete_transient($key);
            printf('<div class="enfa-alert enfa-alert-%1$s"><i class="bi %2$s"></i> %3$s</div>', esc_attr($notice[0]), $notice[0] === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle', esc_html($notice[1]));
        }
    }

    private static function back($page, $args, $type, $message) {
        set_transient('enforms_notice_' . get_current_user_id(), array($type, $message), 60);
        wp_safe_redirect(self::url($page, $args));
        exit;
    }

    private static function guard($action, $cap = 'edit_pages') {
        if (!current_user_can($cap)) {
            wp_die(esc_html__('You are not allowed to do this.', 'enwebs-form-builder'), 403);
        }
        check_admin_referer($action);
    }

    private static function post($key, $default = '') {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers check the nonce.
        return isset($_POST[$key]) ? map_deep(wp_unslash($_POST[$key]), 'sanitize_textarea_field') : $default;
    }

    /* ------------------------------------------------------------------ Pages */

    public static function render_forms() {
        include ENFORMS_DIR . 'views/forms.php';
    }

    public static function render_new() {
        include ENFORMS_DIR . 'views/new.php';
    }

    public static function render_builder() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing.
        $enforms_form = EnForms_Forms::get(isset($_GET['form']) ? absint($_GET['form']) : 0);
        include ENFORMS_DIR . 'views/builder.php';
    }

    public static function render_entries() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen routing.
        $entry_id = isset($_GET['entry']) ? absint($_GET['entry']) : 0;
        if ($entry_id) {
            $enforms_entry = EnForms_Entries::get($entry_id);
            if ($enforms_entry && $enforms_entry->status === 'unread') {
                EnForms_Entries::update($entry_id, array('status' => 'read'));
                $enforms_entry->status = 'read';
            }
            include ENFORMS_DIR . 'views/entry.php';
            return;
        }
        include ENFORMS_DIR . 'views/entries.php';
    }

    public static function render_settings() {
        include ENFORMS_DIR . 'views/settings.php';
    }

    public static function render_help() {
        include ENFORMS_DIR . 'views/help.php';
    }

    public static function render_teaser() {
        $screens = self::pro_screens();
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- menu routing.
        $enforms_screen = isset($screens[$page]) ? $screens[$page] : reset($screens);
        include ENFORMS_DIR . 'views/pro.php';
    }

    /* ------------------------------------------------------------------ Actions */

    public static function ajax_save() {
        check_ajax_referer('enforms_save_form', 'nonce');
        if (!current_user_can('edit_pages')) {
            wp_send_json_error(array('message' => __('You are not allowed to do this.', 'enwebs-form-builder')), 403);
        }
        $data = json_decode((string) self::post('form'), true);
        if (!is_array($data)) {
            wp_send_json_error(array('message' => __('The form could not be saved.', 'enwebs-form-builder')));
        }
        $id = EnForms_Forms::save(isset($data['id']) ? absint($data['id']) : 0, isset($data['title']) ? $data['title'] : '', isset($data['fields']) ? $data['fields'] : array(), isset($data['settings']) ? $data['settings'] : array());
        if (is_wp_error($id)) {
            wp_send_json_error(array('message' => $id->get_error_message()));
        }
        wp_send_json_success(array('form' => EnForms_Forms::get($id)));
    }

    public static function handle_create() {
        self::guard('enforms_create');
        $id = EnForms_Templates::create(sanitize_key(self::post('template', 'blank')));
        if (is_wp_error($id)) {
            self::back('enforms-new', array(), 'error', $id->get_error_message());
        }
        wp_safe_redirect(self::url('enforms-edit', array('form' => $id)));
        exit;
    }

    public static function handle_duplicate() {
        self::guard('enforms_duplicate');
        $id = EnForms_Forms::duplicate(absint(self::post('form')));
        self::back('enforms', array(), $id ? 'success' : 'error', $id ? __('Form duplicated.', 'enwebs-form-builder') : __('The form could not be duplicated.', 'enwebs-form-builder'));
    }

    public static function handle_delete() {
        self::guard('enforms_delete');
        $id = absint(self::post('form'));
        if (get_post_type($id) === EnForms_Forms::TYPE) {
            wp_delete_post($id, true);
            EnForms_Entries::delete_for_form($id);
        }
        self::back('enforms', array(), 'success', __('Form deleted.', 'enwebs-form-builder'));
    }

    public static function handle_entries_bulk() {
        self::guard('enforms_entries_bulk');
        $ids = array_map('absint', (array) self::post('ids', array()));
        $do = sanitize_key(self::post('bulk'));
        if ($ids) {
            if ($do === 'delete') {
                EnForms_Entries::delete($ids);
            } elseif (in_array($do, array('read', 'unread', 'spam'), true)) {
                foreach ($ids as $id) {
                    EnForms_Entries::update($id, array('status' => $do));
                }
            } elseif (in_array($do, array('star', 'unstar'), true)) {
                foreach ($ids as $id) {
                    EnForms_Entries::update($id, array('starred' => $do === 'star' ? 1 : 0));
                }
            }
        }
        $back = array_filter(array('form' => absint(self::post('form_filter')), 'status' => sanitize_key(self::post('status_filter'))));
        self::back('enforms-entries', $back, 'success', __('Done.', 'enwebs-form-builder'));
    }

    public static function handle_entry_update() {
        self::guard('enforms_entry_update');
        $id = absint(self::post('entry'));
        $do = sanitize_key(self::post('do'));
        if ($do === 'delete') {
            EnForms_Entries::delete($id);
            self::back('enforms-entries', array(), 'success', __('Entry deleted.', 'enwebs-form-builder'));
        }
        $map = array('star' => array('starred' => 1), 'unstar' => array('starred' => 0), 'unread' => array('status' => 'unread'), 'spam' => array('status' => 'spam'), 'notspam' => array('status' => 'read'));
        if (isset($map[$do])) {
            EnForms_Entries::update($id, $map[$do]);
        }
        if ($do === 'notes') {
            EnForms_Entries::update($id, array('notes' => sanitize_textarea_field(self::post('notes'))));
        }
        self::back('enforms-entries', array('entry' => $id), 'success', __('Saved.', 'enwebs-form-builder'));
    }

    public static function handle_export() {
        if (!current_user_can('edit_pages')) {
            wp_die(esc_html__('You are not allowed to do this.', 'enwebs-form-builder'), 403);
        }
        check_admin_referer('enforms_export');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked above.
        EnForms_Entries::export(isset($_GET['form']) ? absint($_GET['form']) : 0);
    }

    public static function handle_save_settings() {
        self::guard('enforms_save_settings', 'manage_options');
        EnForms_Settings::save((array) self::post('enforms', array()));
        self::back('enforms-settings', array(), 'success', __('Settings saved.', 'enwebs-form-builder'));
    }
}
