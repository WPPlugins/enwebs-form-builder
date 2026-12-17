<?php
/**
 * Entries list.
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
$enforms_form_id = isset($_GET['form']) ? absint($_GET['form']) : 0;
$enforms_status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
$enforms_search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
$enforms_paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
// phpcs:enable
$enforms_result = EnForms_Entries::query(array('form_id' => $enforms_form_id, 'status' => $enforms_status, 'search' => $enforms_search, 'page' => $enforms_paged));
$enforms_pages = max(1, (int) ceil($enforms_result['total'] / 20));
$enforms_forms = EnForms_Forms::all();
$enforms_titles = array();
foreach ($enforms_forms as $enforms_p) {
    $enforms_titles[$enforms_p->ID] = $enforms_p->post_title;
}
$enforms_format = get_option('date_format') . ' ' . get_option('time_format');
$enforms_export = $enforms_form_id ? wp_nonce_url(admin_url('admin-post.php?action=enforms_export&form=' . $enforms_form_id), 'enforms_export') : '';
?>
<div class="wrap enfa">
    <?php EnForms_Admin::header(__('Entries', 'enwebs-form-builder'), __('Everything people sent through your forms.', 'enwebs-form-builder'), 'bi-inbox'); ?>
    <?php EnForms_Admin::notice(); ?>
    <div class="enfa-card">
        <div class="enfa-card-head enfa-toolbar">
            <form method="get" class="enfa-filters">
                <input type="hidden" name="page" value="enforms-entries">
                <select name="form" onchange="this.form.submit()">
                    <option value="0"><?php esc_html_e('All forms', 'enwebs-form-builder'); ?></option>
                    <?php foreach ($enforms_titles as $enforms_id => $enforms_t) : ?>
                        <option value="<?php echo esc_attr($enforms_id); ?>" <?php selected($enforms_form_id, $enforms_id); ?>><?php echo esc_html($enforms_t); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" onchange="this.form.submit()">
                    <?php foreach (array('' => __('All', 'enwebs-form-builder'), 'unread' => __('Unread', 'enwebs-form-builder'), 'read' => __('Read', 'enwebs-form-builder'), 'starred' => __('Starred', 'enwebs-form-builder'), 'spam' => __('Spam', 'enwebs-form-builder')) as $enforms_k => $enforms_l) : ?>
                        <option value="<?php echo esc_attr($enforms_k); ?>" <?php selected($enforms_status, $enforms_k); ?>><?php echo esc_html($enforms_l); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="search" name="s" value="<?php echo esc_attr($enforms_search); ?>" placeholder="<?php esc_attr_e('Search answers', 'enwebs-form-builder'); ?>">
                <button type="submit" class="enfa-btn enfa-btn-light"><i class="bi bi-search"></i></button>
            </form>
            <?php if ($enforms_export) : ?>
                <a class="enfa-btn enfa-btn-light" href="<?php echo esc_url($enforms_export); ?>"><i class="bi bi-filetype-csv"></i> <?php esc_html_e('Export CSV', 'enwebs-form-builder'); ?></a>
            <?php else : ?>
                <span class="enfa-muted"><?php esc_html_e('Choose a form to export its entries.', 'enwebs-form-builder'); ?></span>
            <?php endif; ?>
        </div>
        <?php if (!$enforms_result['rows']) : ?>
            <div class="enfa-empty enfa-empty-inline"><i class="bi bi-inbox"></i><p><?php esc_html_e('No entries here yet.', 'enwebs-form-builder'); ?></p></div>
        <?php else : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="enfa-bulk">
                <?php wp_nonce_field('enforms_entries_bulk'); ?>
                <input type="hidden" name="action" value="enforms_entries_bulk">
                <input type="hidden" name="form_filter" value="<?php echo esc_attr($enforms_form_id); ?>">
                <input type="hidden" name="status_filter" value="<?php echo esc_attr($enforms_status); ?>">
                <table class="enfa-table enfa-entries">
                    <thead><tr>
                        <th class="enfa-cb"><input type="checkbox" class="enfa-check-all" aria-label="<?php esc_attr_e('Select all', 'enwebs-form-builder'); ?>"></th>
                        <th></th>
                        <th><?php esc_html_e('Summary', 'enwebs-form-builder'); ?></th>
                        <th><?php esc_html_e('Form', 'enwebs-form-builder'); ?></th>
                        <th><?php esc_html_e('Date', 'enwebs-form-builder'); ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($enforms_result['rows'] as $enforms_row) :
                            $enforms_bits = array();
                            foreach ($enforms_row->fields as $enforms_f) {
                                $enforms_txt = EnForms_Fields::to_text($enforms_f, $enforms_f['value']);
                                if ($enforms_txt !== '' && count($enforms_bits) < 3) {
                                    $enforms_bits[] = $enforms_txt;
                                }
                            }
                            ?>
                            <tr class="<?php echo $enforms_row->status === 'unread' ? 'is-unread' : ''; ?>">
                                <td class="enfa-cb"><input type="checkbox" name="ids[]" value="<?php echo esc_attr($enforms_row->id); ?>" aria-label="<?php esc_attr_e('Select', 'enwebs-form-builder'); ?>"></td>
                                <td class="enfa-star"><?php echo $enforms_row->starred ? '<i class="bi bi-star-fill"></i>' : ''; ?></td>
                                <td class="enfa-summary">
                                    <a href="<?php echo esc_url(EnForms_Admin::url('enforms-entries', array('entry' => $enforms_row->id))); ?>"><?php echo esc_html(wp_trim_words(implode(' · ', $enforms_bits), 22)); ?></a>
                                    <?php if ($enforms_row->status === 'unread') : ?><span class="enfa-badge-new"><?php esc_html_e('New', 'enwebs-form-builder'); ?></span><?php endif; ?>
                                    <?php if ($enforms_row->status === 'spam') : ?><span class="enfa-badge-spam"><?php esc_html_e('Spam', 'enwebs-form-builder'); ?></span><?php endif; ?>
                                </td>
                                <td class="enfa-muted"><?php echo esc_html(isset($enforms_titles[$enforms_row->form_id]) ? $enforms_titles[$enforms_row->form_id] : '#' . $enforms_row->form_id); ?></td>
                                <td class="enfa-muted"><?php echo esc_html(mysql2date($enforms_format, $enforms_row->created_at)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="enfa-card-foot">
                    <div class="enfa-bulk-actions">
                        <select name="bulk">
                            <option value="read"><?php esc_html_e('Mark as read', 'enwebs-form-builder'); ?></option>
                            <option value="unread"><?php esc_html_e('Mark as unread', 'enwebs-form-builder'); ?></option>
                            <option value="star"><?php esc_html_e('Star', 'enwebs-form-builder'); ?></option>
                            <option value="unstar"><?php esc_html_e('Remove star', 'enwebs-form-builder'); ?></option>
                            <option value="spam"><?php esc_html_e('Mark as spam', 'enwebs-form-builder'); ?></option>
                            <option value="delete"><?php esc_html_e('Delete', 'enwebs-form-builder'); ?></option>
                        </select>
                        <button type="submit" class="enfa-btn enfa-btn-light"><?php esc_html_e('Apply', 'enwebs-form-builder'); ?></button>
                    </div>
                    <span class="enfa-muted"><?php echo esc_html(sprintf(/* translators: %d: entries */ _n('%d entry', '%d entries', $enforms_result['total'], 'enwebs-form-builder'), $enforms_result['total'])); ?></span>
                    <?php if ($enforms_pages > 1) : ?>
                        <span class="enfa-pages"><?php echo wp_kses_post(paginate_links(array('base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $enforms_paged, 'total' => $enforms_pages, 'prev_text' => '&lsaquo;', 'next_text' => '&rsaquo;'))); ?></span>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php EnForms_Admin::footer(); ?>
</div>
