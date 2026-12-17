<?php
/**
 * Plugin Name:       Enwebs Form Builder
 * Plugin URI:        https://enwebs.net/free-tools/enwebs-form-builder
 * Description:       Drag and drop form builder: contact, quote and survey forms with entries in your dashboard, email notifications, auto-replies, spam protection and ready-made templates.
 * Version:           1.0.5
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Enwebs Estudios
 * Author URI:        https://enwebs.net
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       enwebs-form-builder
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ENFORMS_VERSION', '1.0.5');
define('ENFORMS_FILE', __FILE__);
define('ENFORMS_DIR', plugin_dir_path(__FILE__));
require_once ENFORMS_DIR . 'includes/class-enforms-kses.php';
define('ENFORMS_URL', plugin_dir_url(__FILE__));

/**
 * Asset version: plugin version plus the file's modification time.
 */
function enforms_asset_ver($relative) {
    $file = ENFORMS_DIR . $relative;
    return ENFORMS_VERSION . (file_exists($file) ? '.' . filemtime($file) : '');
}

foreach (array('settings', 'fields', 'forms', 'templates', 'tags', 'entries', 'spam', 'render', 'submit', 'block', 'builders', 'admin') as $enforms_part) {
    require_once ENFORMS_DIR . 'includes/class-enforms-' . $enforms_part . '.php';
}
unset($enforms_part);

add_action('plugins_loaded', function () {
    EnForms_Forms::init();
    EnForms_Entries::init();
    EnForms_Render::init();
    EnForms_Submit::init();
    EnForms_Block::init();
    EnForms_Builders::init();
    if (is_admin()) {
        EnForms_Admin::init();
    }
    /**
     * Fires when Enwebs Form Builder is loaded (add-ons hook in here).
     */
    do_action('enforms_loaded');
}, 5);

register_activation_hook(__FILE__, array('EnForms_Entries', 'install'));
