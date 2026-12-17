<?php
/**
 * Beaver Builder: output of the Enwebs Form Builder module. Expects $settings.
 */

if (!defined('ABSPATH')) {
    exit;
}

echo wp_kses(EnForms_Render::form(isset($settings->form_id) ? (int) $settings->form_id : 0, isset($settings->show_title) && $settings->show_title === 'yes'), EnForms_Kses::ui());
