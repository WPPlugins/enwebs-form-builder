<?php
/**
 * Uninstall Enwebs Form Builder: remove forms, entries and settings.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;
$enforms_ids = get_posts(array('post_type' => 'enform', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids'));
foreach ($enforms_ids as $enforms_id) {
    wp_delete_post($enforms_id, true);
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing the plugin's own table.
$wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'enforms_entries'));
delete_option('enforms_settings');
delete_option('enforms_db');
wp_clear_scheduled_hook('enforms_cleanup');
