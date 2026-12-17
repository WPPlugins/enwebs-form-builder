<?php
/**
 * "Enwebs Form Builder" block for the block editor (rendered on the server, no build step needed).
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Block {

    public static function init() {
        add_action('init', array(__CLASS__, 'register'));
    }

    public static function register() {
        if (!function_exists('register_block_type')) {
            return;
        }
        wp_register_script('enforms-block', ENFORMS_URL . 'assets/js/block.js', array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n'), enforms_asset_ver('assets/js/block.js'), true);
        register_block_type('enforms/form', array(
            'api_version' => 3,
            'title' => __('Enwebs Form Builder', 'enwebs-form-builder'),
            'category' => 'widgets',
            'icon' => 'feedback',
            'editor_script' => 'enforms-block',
            'editor_style' => 'enforms-block-editor',
            'attributes' => array(
                'formId' => array('type' => 'number', 'default' => 0),
                'showTitle' => array('type' => 'boolean', 'default' => false),
            ),
            'render_callback' => array(__CLASS__, 'render'),
        ));
        wp_register_style('enforms-block-editor', ENFORMS_URL . 'assets/css/front.css', array(), enforms_asset_ver('assets/css/front.css'));
        add_action('enqueue_block_editor_assets', array(__CLASS__, 'editor_data'));
    }

    public static function editor_data() {
        $forms = array();
        foreach (EnForms_Forms::all() as $post) {
            $forms[] = array('value' => $post->ID, 'label' => $post->post_title);
        }
        wp_localize_script('enforms-block', 'enforms_block_vars', array(
            'forms' => $forms,
            'newUrl' => admin_url('admin.php?page=enforms-new'),
            'i18n' => array(
                'title' => __('Enwebs Form Builder', 'enwebs-form-builder'),
                'choose' => __('Choose a form', 'enwebs-form-builder'),
                'none' => __('You have no forms yet.', 'enwebs-form-builder'),
                'create' => __('Create a form', 'enwebs-form-builder'),
                'showTitle' => __('Show the form name', 'enwebs-form-builder'),
                'form' => __('Form', 'enwebs-form-builder'),
            ),
        ));
    }

    public static function render($attrs) {
        return wp_kses(EnForms_Render::form(isset($attrs['formId']) ? (int) $attrs['formId'] : 0, !empty($attrs['showTitle'])), EnForms_Kses::ui());
    }
}
