<?php
/**
 * "Enwebs Form Builder" module for Divi. Divi 5 loads it through its support for Divi 4 modules.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Divi_Module extends ET_Builder_Module {

    public $slug = 'enforms_divi_form';
    public $vb_support = 'partial';

    public function init() {
        $this->name = esc_html__('Enwebs Form Builder', 'enwebs-form-builder');
        $this->icon_path = ENFORMS_DIR . 'assets/img/icon.svg';
        $this->main_css_element = '%%order_class%%';
        $this->settings_modal_toggles = array(
            'general' => array(
                'toggles' => array(
                    'main_content' => esc_html__('Form', 'enwebs-form-builder'),
                ),
            ),
        );
        $this->advanced_fields = array(
            'fonts' => false,
            'text' => false,
            'button' => false,
            'link_options' => false,
        );
    }

    public function get_fields() {
        return array(
            'form_id' => array(
                'label' => esc_html__('Form', 'enwebs-form-builder'),
                'type' => 'select',
                'option_category' => 'basic_option',
                'options' => EnForms_Builders::choices(),
                'default' => '',
                'toggle_slug' => 'main_content',
            ),
            'show_title' => array(
                'label' => esc_html__('Show the form name', 'enwebs-form-builder'),
                'type' => 'yes_no_button',
                'option_category' => 'configuration',
                'options' => array('off' => esc_html__('No', 'enwebs-form-builder'), 'on' => esc_html__('Yes', 'enwebs-form-builder')),
                'default' => 'off',
                'toggle_slug' => 'main_content',
            ),
        );
    }

    public function render($attrs, $content, $render_slug) {
        $id = isset($this->props['form_id']) ? (int) $this->props['form_id'] : 0;
        return wp_kses(EnForms_Render::form($id, isset($this->props['show_title']) && $this->props['show_title'] === 'on'), EnForms_Kses::ui());
    }
}
