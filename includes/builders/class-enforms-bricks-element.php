<?php
/**
 * "Enwebs Form Builder" element for Bricks.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Bricks_Element extends \Bricks\Element {

    public $category = 'general';
    public $name = 'enforms-form';
    public $icon = 'ti-layout-list-post';

    public function get_label() {
        return esc_html__('Enwebs Form Builder', 'enwebs-form-builder');
    }

    public function get_keywords() {
        return array('form', 'contact', 'enforms');
    }

    public function set_controls() {
        $this->controls['formId'] = array(
            'tab' => 'content',
            'label' => esc_html__('Form', 'enwebs-form-builder'),
            'type' => 'select',
            'options' => EnForms_Builders::choices(false),
            'placeholder' => esc_html__('Choose a form', 'enwebs-form-builder'),
        );
        $this->controls['showTitle'] = array(
            'tab' => 'content',
            'label' => esc_html__('Show the form name', 'enwebs-form-builder'),
            'type' => 'checkbox',
        );
    }

    public function enqueue_scripts() {
        EnForms_Render::enqueue();
    }

    public function render() {
        $id = isset($this->settings['formId']) ? (int) $this->settings['formId'] : 0;
        $html = $id ? EnForms_Render::form($id, !empty($this->settings['showTitle'])) : '';
        if ($html === '' && (function_exists('bricks_is_builder_call') && bricks_is_builder_call() || function_exists('bricks_is_builder') && bricks_is_builder())) {
            $html = '<p class="enf-missing">' . esc_html__('Choose a form in the element settings.', 'enwebs-form-builder') . '</p>';
        }
        echo wp_kses('<div ' . $this->render_attributes('_root') . '>' . $html . '</div>', EnForms_Kses::ui());
    }
}
