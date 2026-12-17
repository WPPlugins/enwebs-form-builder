<?php
/**
 * "Enwebs Form Builder" module for Beaver Builder. Its output is in includes/frontend.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Beaver_Module extends FLBuilderModule {

    public function __construct() {
        parent::__construct(array(
            'name' => __('Enwebs Form Builder', 'enwebs-form-builder'),
            'description' => __('Show a form made with Enwebs Form Builder', 'enwebs-form-builder'),
            'category' => __('Basic', 'enwebs-form-builder'),
            'dir' => ENFORMS_DIR . 'includes/builders/enforms-beaver/',
            'url' => ENFORMS_URL . 'includes/builders/enforms-beaver/',
            'icon' => 'icon.svg',
            'partial_refresh' => true,
        ));
    }

    public function enqueue_scripts() {
        EnForms_Render::enqueue();
    }
}
