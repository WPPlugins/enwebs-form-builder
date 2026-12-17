<?php
/**
 * Page builders: an "Enwebs Form Builder" element for Elementor, Divi 5 (native module) and Divi 4, Beaver Builder,
 * Bricks and WPBakery. Spectra and other block plugins use the Enwebs Form Builder block.
 * Each integration loads only when its builder is active.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Builders {

    public static function init() {
        add_action('elementor/widgets/register', array(__CLASS__, 'elementor'));
        add_action('init', array(__CLASS__, 'beaver'));
        add_action('init', array(__CLASS__, 'bricks'), 11);
        add_action('et_builder_ready', array(__CLASS__, 'divi'));
        add_action('divi_module_library_modules_dependency_tree', array(__CLASS__, 'divi5'));
        add_action('divi_visual_builder_assets_before_enqueue_scripts', array(__CLASS__, 'divi5_assets'));
        add_action('rest_api_init', array(__CLASS__, 'rest'));
        add_action('vc_before_init', array(__CLASS__, 'wpbakery'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'editor_assets'), 20);
    }

    /**
     * Forms for a select control: id => name.
     */
    public static function choices($empty = true) {
        $out = $empty ? array('' => __('Choose a form', 'enwebs-form-builder')) : array();
        foreach (EnForms_Forms::all() as $post) {
            $out[$post->ID] = $post->post_title;
        }
        return $out;
    }

    /**
     * Whether the page is open in a visual builder, where elements are often added
     * after the page loads (the form styles must already be there).
     */
    public static function is_editing() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- only detects the builder screens.
        if (isset($_GET['elementor-preview']) || isset($_GET['fl_builder']) || isset($_GET['et_fb']) || isset($_GET['vc_editable']) || isset($_GET['bricks'])) {
            return true;
        }
        // phpcs:enable
        if (function_exists('bricks_is_builder') && bricks_is_builder()) {
            return true;
        }
        if (function_exists('et_core_is_fb_enabled') && et_core_is_fb_enabled()) {
            return true;
        }
        return class_exists('FLBuilderModel') && FLBuilderModel::is_builder_active();
    }

    public static function editor_assets() {
        if (self::is_editing() && current_user_can('edit_posts')) {
            EnForms_Render::enqueue();
        }
    }

    /* ------------------------------------------------------------------ Elementor */

    public static function elementor($manager) {
        if (!class_exists('\Elementor\Widget_Base')) {
            return;
        }
        require_once ENFORMS_DIR . 'includes/builders/class-enforms-elementor-widget.php';
        $manager->register(new EnForms_Elementor_Widget());
    }

    /* ------------------------------------------------------------------ Beaver Builder */

    public static function beaver() {
        if (!class_exists('FLBuilder') || !class_exists('FLBuilderModule')) {
            return;
        }
        require_once ENFORMS_DIR . 'includes/builders/enforms-beaver/enforms-beaver.php';
        FLBuilder::register_module('EnForms_Beaver_Module', array(
            'general' => array(
                'title' => __('Form', 'enwebs-form-builder'),
                'sections' => array(
                    'general' => array(
                        'title' => '',
                        'fields' => array(
                            'form_id' => array(
                                'type' => 'select',
                                'label' => __('Form', 'enwebs-form-builder'),
                                'default' => '',
                                'options' => self::choices(),
                            ),
                            'show_title' => array(
                                'type' => 'select',
                                'label' => __('Show the form name', 'enwebs-form-builder'),
                                'default' => 'no',
                                'options' => array('no' => __('No', 'enwebs-form-builder'), 'yes' => __('Yes', 'enwebs-form-builder')),
                            ),
                        ),
                    ),
                ),
            ),
        ));
    }

    /* ------------------------------------------------------------------ Bricks */

    public static function bricks() {
        if (!class_exists('\Bricks\Elements') || !class_exists('\Bricks\Element')) {
            return;
        }
        \Bricks\Elements::register_element(ENFORMS_DIR . 'includes/builders/class-enforms-bricks-element.php');
    }

    /* ------------------------------------------------------------------ Divi */

    /**
     * A Divi module. Divi 5 runs it through its support for Divi 4 modules.
     */
    public static function divi() {
        if (!class_exists('ET_Builder_Module')) {
            return;
        }
        require_once ENFORMS_DIR . 'includes/builders/class-enforms-divi-module.php';
        new EnForms_Divi_Module();
    }

    /**
     * Native Divi 5 module.
     */
    public static function divi5($tree) {
        if (!interface_exists('ET\\Builder\\Framework\\DependencyManagement\\Interfaces\\DependencyInterface') || !is_object($tree)) {
            return;
        }
        require_once ENFORMS_DIR . 'includes/builders/divi5/class-enforms-divi5-module.php';
        $tree->add_dependency(new EnForms_Divi5_Module());
    }

    /**
     * Module definition for the Divi 5 Visual Builder, with the forms and translated labels.
     */
    public static function divi5_metadata() {
        $meta = json_decode((string) file_get_contents(ENFORMS_DIR . 'includes/builders/divi5/module.json'), true); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local JSON file of this plugin.
        if (!is_array($meta)) {
            return null;
        }
        $options = array('' => array('label' => __('Choose a form', 'enwebs-form-builder')));
        foreach (self::choices(false) as $id => $name) {
            $options[(string) $id] = array('label' => $name);
        }
        $form = &$meta['attributes']['form']['settings']['advanced'];
        $form['formId']['item']['component']['props']['options'] = $options;
        $form['formId']['item']['label'] = __('Form', 'enwebs-form-builder');
        $form['formId']['item']['description'] = __('Choose the form to show.', 'enwebs-form-builder');
        $form['showTitle']['item']['label'] = __('Show the form name', 'enwebs-form-builder');
        $meta['settings']['groups']['contentForm']['component']['props']['groupLabel'] = __('Form', 'enwebs-form-builder');
        $meta['description'] = __('Show a form made with Enwebs Form Builder', 'enwebs-form-builder');
        return $meta;
    }

    public static function divi5_assets() {
        if (!class_exists('ET\\Builder\\VisualBuilder\\Assets\\PackageBuildManager')) {
            return;
        }
        \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(array(
            'name' => 'enforms-divi5',
            'version' => enforms_asset_ver('includes/builders/divi5/module.js'),
            'script' => array(
                'src' => ENFORMS_URL . 'includes/builders/divi5/module.js',
                'deps' => array('divi-vendor-react', 'divi-vendor-wp-hooks', 'divi-module-library', 'divi-module'),
                'enqueue_top_window' => false,
                'enqueue_app_window' => true,
                'data_app_window' => array(
                    'metadata' => self::divi5_metadata(),
                    'conversionOutline' => json_decode((string) file_get_contents(ENFORMS_DIR . 'includes/builders/divi5/conversion-outline.json'), true), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local JSON file of this plugin.
                    'rest' => esc_url_raw(rest_url('enforms/v1/preview/')),
                    'nonce' => wp_create_nonce('wp_rest'),
                    'i18n' => array(
                        'choose' => __('Choose a form in the module settings.', 'enwebs-form-builder'),
                        'loading' => __('Loading…', 'enwebs-form-builder'),
                    ),
                ),
            ),
        ));
    }

    /**
     * HTML of a form for builder previews.
     */
    public static function rest() {
        register_rest_route('enforms/v1', '/preview/(?P<id>\\d+)', array(
            'methods' => 'GET',
            'callback' => function ($request) {
                return rest_ensure_response(array('html' => wp_kses(EnForms_Render::form((int) $request['id'], !empty($request['title'])), EnForms_Kses::ui())));
            },
            'permission_callback' => function () {
                return current_user_can('edit_pages');
            },
            'args' => array(
                'id' => array('sanitize_callback' => 'absint'),
                'title' => array('sanitize_callback' => 'rest_sanitize_boolean'),
            ),
        ));
    }

    /* ------------------------------------------------------------------ WPBakery */

    public static function wpbakery() {
        if (!function_exists('vc_map')) {
            return;
        }
        $forms = array(__('Choose a form', 'enwebs-form-builder') => '');
        foreach (self::choices(false) as $id => $name) {
            $forms[$name . ' (#' . $id . ')'] = (string) $id;
        }
        vc_map(array(
            'name' => __('Enwebs Form Builder', 'enwebs-form-builder'),
            'base' => 'enform',
            'icon' => ENFORMS_URL . 'assets/img/icon.svg',
            'category' => __('Content', 'enwebs-form-builder'),
            'description' => __('Show a form made with Enwebs Form Builder', 'enwebs-form-builder'),
            'params' => array(
                array(
                    'type' => 'dropdown',
                    'heading' => __('Form', 'enwebs-form-builder'),
                    'param_name' => 'id',
                    'value' => $forms,
                    'admin_label' => true,
                ),
                array(
                    'type' => 'dropdown',
                    'heading' => __('Show the form name', 'enwebs-form-builder'),
                    'param_name' => 'title',
                    'value' => array(__('No', 'enwebs-form-builder') => 'no', __('Yes', 'enwebs-form-builder') => 'yes'),
                ),
            ),
        ));
    }
}
