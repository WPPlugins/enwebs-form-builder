<?php
/**
 * All forms.
 */

if (!defined('ABSPATH')) {
    exit;
}

$enforms_list = EnForms_Forms::all();
$enforms_counts = EnForms_Entries::counts();
$enforms_new = '<a class="enfa-btn enfa-btn-white" href="' . esc_url(EnForms_Admin::url('enforms-new')) . '"><i class="bi bi-plus-lg"></i> ' . esc_html__('New form', 'enwebs-form-builder') . '</a>';
?>
<div class="wrap enfa">
    <?php EnForms_Admin::header(__('Forms', 'enwebs-form-builder'), __('Build forms by dragging fields, and receive every answer in your dashboard and your inbox.', 'enwebs-form-builder'), 'bi-ui-checks-grid', false, $enforms_new); ?>
    <?php EnForms_Admin::notice(); ?>

    <?php if (!$enforms_list) : ?>
        <div class="enfa-card enfa-empty">
            <i class="bi bi-ui-checks-grid"></i>
            <h2><?php esc_html_e('Create your first form', 'enwebs-form-builder'); ?></h2>
            <p><?php esc_html_e('Start from a template (contact, quote, survey…) or from scratch. It takes a minute.', 'enwebs-form-builder'); ?></p>
            <a class="enfa-btn enfa-btn-primary" href="<?php echo esc_url(EnForms_Admin::url('enforms-new')); ?>"><i class="bi bi-plus-lg"></i> <?php esc_html_e('New form', 'enwebs-form-builder'); ?></a>
        </div>
    <?php else : ?>
        <div class="enfa-card">
            <table class="enfa-table">
                <thead><tr>
                    <th><?php esc_html_e('Form', 'enwebs-form-builder'); ?></th>
                    <th><?php esc_html_e('Shortcode', 'enwebs-form-builder'); ?></th>
                    <th><?php esc_html_e('Entries', 'enwebs-form-builder'); ?></th>
                    <th><?php esc_html_e('Created', 'enwebs-form-builder'); ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($enforms_list as $enforms_post) :
                        $enforms_c = isset($enforms_counts[$enforms_post->ID]) ? $enforms_counts[$enforms_post->ID] : array('total' => 0, 'unread' => 0);
                        $enforms_code = '[enform id="' . $enforms_post->ID . '"]';
                        ?>
                        <tr>
                            <td>
                                <a class="enfa-form-name" href="<?php echo esc_url(EnForms_Admin::url('enforms-edit', array('form' => $enforms_post->ID))); ?>"><?php echo esc_html($enforms_post->post_title); ?></a>
                            </td>
                            <td><button type="button" class="enfa-code" data-copy="<?php echo esc_attr($enforms_code); ?>" title="<?php esc_attr_e('Copy', 'enwebs-form-builder'); ?>"><code><?php echo esc_html($enforms_code); ?></code> <i class="bi bi-clipboard"></i></button></td>
                            <td>
                                <a href="<?php echo esc_url(EnForms_Admin::url('enforms-entries', array('form' => $enforms_post->ID))); ?>" class="enfa-count"><?php echo esc_html($enforms_c['total']); ?></a>
                                <?php if ($enforms_c['unread']) : ?><span class="enfa-badge-new"><?php echo esc_html(sprintf(/* translators: %d: unread entries */ _n('%d new', '%d new', $enforms_c['unread'], 'enwebs-form-builder'), $enforms_c['unread'])); ?></span><?php endif; ?>
                            </td>
                            <td class="enfa-muted"><?php echo esc_html(get_the_date('', $enforms_post)); ?></td>
                            <td class="enfa-row-actions">
                                <a class="enfa-icon-btn" href="<?php echo esc_url(EnForms_Admin::url('enforms-edit', array('form' => $enforms_post->ID))); ?>" title="<?php esc_attr_e('Edit', 'enwebs-form-builder'); ?>"><i class="bi bi-pencil"></i></a>
                                <a class="enfa-icon-btn" href="<?php echo esc_url(wp_nonce_url(add_query_arg('enforms_preview', $enforms_post->ID, home_url('/')), 'enforms_preview')); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e('Preview', 'enwebs-form-builder'); ?>"><i class="bi bi-eye"></i></a>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php wp_nonce_field('enforms_duplicate'); ?>
                                    <input type="hidden" name="action" value="enforms_duplicate"><input type="hidden" name="form" value="<?php echo esc_attr($enforms_post->ID); ?>">
                                    <button type="submit" class="enfa-icon-btn" title="<?php esc_attr_e('Duplicate', 'enwebs-form-builder'); ?>"><i class="bi bi-copy"></i></button>
                                </form>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="enfa-confirm-delete">
                                    <?php wp_nonce_field('enforms_delete'); ?>
                                    <input type="hidden" name="action" value="enforms_delete"><input type="hidden" name="form" value="<?php echo esc_attr($enforms_post->ID); ?>">
                                    <button type="submit" class="enfa-icon-btn is-danger" title="<?php esc_attr_e('Delete', 'enwebs-form-builder'); ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php EnForms_Admin::footer(); ?>
</div>
