<?php
/**
 * New form: choose a template.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap enfa">
    <?php EnForms_Admin::header(__('New form', 'enwebs-form-builder'), __('Choose a template. You can change everything afterwards.', 'enwebs-form-builder'), 'bi-magic'); ?>
    <?php EnForms_Admin::notice(); ?>
    <div class="enfa-templates">
        <?php foreach (EnForms_Templates::all() as $enforms_key => $enforms_t) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="enfa-template">
                <?php wp_nonce_field('enforms_create'); ?>
                <input type="hidden" name="action" value="enforms_create">
                <input type="hidden" name="template" value="<?php echo esc_attr($enforms_key); ?>">
                <button type="submit">
                    <span class="enfa-template-icon"><i class="bi <?php echo esc_attr($enforms_t['icon']); ?>"></i></span>
                    <strong><?php echo esc_html($enforms_t['title']); ?></strong>
                    <span><?php echo esc_html($enforms_t['description']); ?></span>
                    <?php if ($enforms_t['fields']) : ?>
                        <small><?php echo esc_html(sprintf(/* translators: %d: number of fields */ _n('%d field', '%d fields', count($enforms_t['fields']), 'enwebs-form-builder'), count($enforms_t['fields']))); ?></small>
                    <?php endif; ?>
                </button>
            </form>
        <?php endforeach; ?>
    </div>
    <?php EnForms_Admin::footer(); ?>
</div>
