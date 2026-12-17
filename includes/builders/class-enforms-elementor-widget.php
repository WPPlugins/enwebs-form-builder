<?php
/**
 * Elementor widget that shows an Enwebs Form Builder form.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Elementor_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'enforms_form';
    }

    public function get_title() {
        return __('Enwebs Form Builder', 'enwebs-form-builder');
    }

    public function get_icon() {
        return 'eicon-form-horizontal';
    }

    public function get_categories() {
        return array('general');
    }

    public function get_style_depends() {
        return array('enforms');
    }

    public function get_script_depends() {
        return array('enforms');
    }

    public function get_keywords() {
        return array('form', 'contact', 'enforms');
    }

    protected function register_controls() {
        $this->start_controls_section('content', array('label' => __('Form', 'enwebs-form-builder')));
        $this->add_control('form', array('label' => __('Form', 'enwebs-form-builder'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => EnForms_Builders::choices(), 'default' => ''));
        $this->add_control('title', array('label' => __('Show the form name', 'enwebs-form-builder'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => ''));
        $this->end_controls_section();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        echo wp_kses(EnForms_Render::form((int) $s['form'], $s['title'] === 'yes'), EnForms_Kses::ui());
    }
}
