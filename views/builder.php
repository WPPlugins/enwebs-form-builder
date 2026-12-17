<?php
/**
 * Form builder. The editor is drawn by assets/js/builder.js. Expects $enforms_form.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap enfa enfb-wrap">
    <?php if (!$enforms_form) : ?>
        <div class="enfa-alert enfa-alert-error"><?php esc_html_e('This form does not exist.', 'enwebs-form-builder'); ?> <a href="<?php echo esc_url(EnForms_Admin::url()); ?>"><?php esc_html_e('All forms', 'enwebs-form-builder'); ?></a></div>
    <?php else : ?>
        <div class="enfb-top">
            <a class="enfb-back" href="<?php echo esc_url(EnForms_Admin::url()); ?>" title="<?php esc_attr_e('All forms', 'enwebs-form-builder'); ?>"><i class="bi bi-arrow-left"></i></a>
            <input type="text" class="enfb-title" value="<?php echo esc_attr($enforms_form['title']); ?>" aria-label="<?php esc_attr_e('Form name', 'enwebs-form-builder'); ?>">
            <button type="button" class="enfa-code" data-copy="<?php echo esc_attr('[enform id="' . $enforms_form['id'] . '"]'); ?>"><code>[enform id="<?php echo esc_html($enforms_form['id']); ?>"]</code> <i class="bi bi-clipboard"></i></button>
            <span class="enfb-status" role="status"></span>
            <a class="enfa-btn enfa-btn-light" href="<?php echo esc_url(wp_nonce_url(add_query_arg('enforms_preview', $enforms_form['id'], home_url('/')), 'enforms_preview')); ?>" target="_blank" rel="noopener"><i class="bi bi-eye"></i> <?php esc_html_e('Preview', 'enwebs-form-builder'); ?></a>
            <button type="button" class="enfa-btn enfa-btn-primary enfb-save"><i class="bi bi-check2-circle"></i> <?php esc_html_e('Save', 'enwebs-form-builder'); ?></button>
        </div>
        <div class="enfb">
            <aside class="enfb-palette" aria-label="<?php esc_attr_e('Fields', 'enwebs-form-builder'); ?>"></aside>
            <main class="enfb-canvas">
                <div class="enfb-paper">
                    <div class="enf-wrap enfb-preview">
                        <div class="enfb-fields enf-fields"></div>
                        <div class="enf-actions"><span class="enf-submit enfb-submit"><span></span></span></div>
                    </div>
                </div>
            </main>
            <aside class="enfb-panel">
                <nav class="enfb-tabs" role="tablist">
                    <button type="button" class="is-active" data-tab="field"><i class="bi bi-input-cursor"></i> <?php esc_html_e('Field', 'enwebs-form-builder'); ?></button>
                    <button type="button" data-tab="form"><i class="bi bi-sliders"></i> <?php esc_html_e('Form', 'enwebs-form-builder'); ?></button>
                    <button type="button" data-tab="emails"><i class="bi bi-envelope"></i> <?php esc_html_e('Emails', 'enwebs-form-builder'); ?></button>
                </nav>
                <div class="enfb-tab is-active" data-tab="field"></div>
                <div class="enfb-tab" data-tab="form"></div>
                <div class="enfb-tab" data-tab="emails"></div>
            </aside>
        </div>
    <?php endif; ?>
</div>
