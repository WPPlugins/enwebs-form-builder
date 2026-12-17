<?php
/**
 * One entry. Expects $enforms_entry.
 */

if (!defined('ABSPATH')) {
    exit;
}

$enforms_form = $enforms_entry ? EnForms_Forms::get($enforms_entry->form_id) : null;
$enforms_reply = '';
if ($enforms_entry) {
    foreach ($enforms_entry->fields as $enforms_f) {
        if ($enforms_f['type'] === 'email' && is_email($enforms_f['value'])) {
            $enforms_reply = $enforms_f['value'];
            break;
        }
    }
}
$enforms_action = function ($do, $label, $icon, $class = 'enfa-btn-light') use ($enforms_entry) {
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('enforms_entry_update'); ?>
        <input type="hidden" name="action" value="enforms_entry_update">
        <input type="hidden" name="entry" value="<?php echo esc_attr($enforms_entry->id); ?>">
        <input type="hidden" name="do" value="<?php echo esc_attr($do); ?>">
        <button type="submit" class="enfa-btn <?php echo esc_attr($class); ?>"><i class="bi <?php echo esc_attr($icon); ?>"></i> <?php echo esc_html($label); ?></button>
    </form>
    <?php
};
?>
<div class="wrap enfa">
    <?php
    /* translators: %d: entry number */
    EnForms_Admin::header($enforms_entry ? sprintf(__('Entry #%d', 'enwebs-form-builder'), $enforms_entry->id) : __('Entry', 'enwebs-form-builder'), $enforms_form ? $enforms_form['title'] : '', 'bi-envelope-open');
    ?>
    <?php EnForms_Admin::notice(); ?>
    <p><a href="<?php echo esc_url(EnForms_Admin::url('enforms-entries', $enforms_entry ? array('form' => $enforms_entry->form_id) : array())); ?>"><i class="bi bi-arrow-left"></i> <?php esc_html_e('Entries', 'enwebs-form-builder'); ?></a></p>
    <?php if (!$enforms_entry) : ?>
        <div class="enfa-alert enfa-alert-error"><?php esc_html_e('This entry no longer exists.', 'enwebs-form-builder'); ?></div>
    <?php else : ?>
        <div class="enfa-cols">
            <div class="enfa-col">
                <section class="enfa-card">
                    <div class="enfa-card-head"><h2><i class="bi bi-card-text"></i> <?php esc_html_e('Answers', 'enwebs-form-builder'); ?></h2></div>
                    <div class="enfa-card-body">
                        <dl class="enfa-answers">
                            <?php foreach ($enforms_entry->fields as $enforms_f) :
                                $enforms_txt = EnForms_Fields::to_text($enforms_f, $enforms_f['value']);
                                ?>
                                <dt><?php echo esc_html($enforms_f['label'] !== '' ? $enforms_f['label'] : $enforms_f['id']); ?></dt>
                                <dd>
                                    <?php
                                    /**
                                     * Filters the HTML of an answer (add-ons show uploaded files or signatures).
                                     *
                                     * @param string|null $html  Null for the default display.
                                     * @param array       $field Field with its value.
                                     */
                                    $enforms_html = apply_filters('enforms_answer_html', null, $enforms_f);
                                    if ($enforms_html !== null) {
                                        echo wp_kses_post($enforms_html);
                                    } elseif ($enforms_txt === '') {
                                        echo '<span class="enfa-muted">—</span>';
                                    } elseif ($enforms_f['type'] === 'email' && is_email($enforms_txt)) {
                                        echo '<a href="mailto:' . esc_attr($enforms_txt) . '">' . esc_html($enforms_txt) . '</a>';
                                    } elseif ($enforms_f['type'] === 'url') {
                                        echo '<a href="' . esc_url($enforms_txt) . '" target="_blank" rel="noopener noreferrer nofollow">' . esc_html($enforms_txt) . '</a>';
                                    } elseif ($enforms_f['type'] === 'phone') {
                                        echo '<a href="tel:' . esc_attr(preg_replace('/[^\d+]/', '', $enforms_txt)) . '">' . esc_html($enforms_txt) . '</a>';
                                    } else {
                                        echo nl2br(esc_html($enforms_txt));
                                    }
                                    /**
                                     * Prints extra content for an answer (add-ons show uploaded files here).
                                     *
                                     * @param array $field Field with its value.
                                     */
                                    do_action('enforms_entry_answer', $enforms_f);
                                    ?>
                                </dd>
                            <?php endforeach; ?>
                        </dl>
                    </div>
                </section>
                <section class="enfa-card">
                    <div class="enfa-card-head"><h2><i class="bi bi-sticky"></i> <?php esc_html_e('Private notes', 'enwebs-form-builder'); ?></h2></div>
                    <div class="enfa-card-body">
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('enforms_entry_update'); ?>
                            <input type="hidden" name="action" value="enforms_entry_update">
                            <input type="hidden" name="entry" value="<?php echo esc_attr($enforms_entry->id); ?>">
                            <input type="hidden" name="do" value="notes">
                            <textarea name="notes" rows="4" class="enfa-notes" placeholder="<?php esc_attr_e('Only your team sees these notes: call back on Monday, quote sent…', 'enwebs-form-builder'); ?>"><?php echo esc_textarea((string) $enforms_entry->notes); ?></textarea>
                            <button type="submit" class="enfa-btn enfa-btn-light"><i class="bi bi-check2"></i> <?php esc_html_e('Save notes', 'enwebs-form-builder'); ?></button>
                        </form>
                    </div>
                </section>
            </div>
            <div class="enfa-col enfa-col-side">
                <section class="enfa-card">
                    <div class="enfa-card-head"><h2><i class="bi bi-info-circle"></i> <?php esc_html_e('Details', 'enwebs-form-builder'); ?></h2></div>
                    <div class="enfa-card-body">
                        <dl class="enfa-meta">
                            <dt><?php esc_html_e('Date', 'enwebs-form-builder'); ?></dt><dd><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $enforms_entry->created_at)); ?></dd>
                            <?php if ($enforms_entry->page_url) : ?><dt><?php esc_html_e('Page', 'enwebs-form-builder'); ?></dt><dd><a href="<?php echo esc_url($enforms_entry->page_url); ?>" target="_blank" rel="noopener"><?php $enforms_pid = url_to_postid($enforms_entry->page_url); echo esc_html($enforms_pid ? get_the_title($enforms_pid) : preg_replace('#^https?://[^/]+#', '', $enforms_entry->page_url)); ?></a></dd><?php endif; ?>
                            <?php if ($enforms_entry->user_id) : $enforms_u = get_userdata($enforms_entry->user_id); ?><dt><?php esc_html_e('User', 'enwebs-form-builder'); ?></dt><dd><?php echo $enforms_u ? '<a href="' . esc_url(get_edit_user_link($enforms_u->ID)) . '">' . esc_html($enforms_u->display_name) . '</a>' : '—'; ?></dd><?php endif; ?>
                            <?php if ($enforms_entry->ip) : ?><dt>IP</dt><dd><?php echo esc_html($enforms_entry->ip); ?></dd><?php endif; ?>
                        </dl>
                        <div class="enfa-entry-actions">
                            <?php if ($enforms_reply) : ?>
                                <a class="enfa-btn enfa-btn-primary" href="<?php echo esc_url('mailto:' . $enforms_reply . '?subject=' . rawurlencode('Re: ' . ($enforms_form ? $enforms_form['title'] : ''))); ?>"><i class="bi bi-reply"></i> <?php esc_html_e('Reply by email', 'enwebs-form-builder'); ?></a>
                            <?php endif; ?>
                            <?php
                            $enforms_action($enforms_entry->starred ? 'unstar' : 'star', $enforms_entry->starred ? __('Remove star', 'enwebs-form-builder') : __('Star', 'enwebs-form-builder'), $enforms_entry->starred ? 'bi-star-fill' : 'bi-star');
                            $enforms_action('unread', __('Mark as unread', 'enwebs-form-builder'), 'bi-envelope');
                            if ($enforms_entry->status === 'spam') {
                                $enforms_action('notspam', __('Not spam', 'enwebs-form-builder'), 'bi-check2-circle');
                            } else {
                                $enforms_action('spam', __('Spam', 'enwebs-form-builder'), 'bi-shield-exclamation');
                            }
                            $enforms_action('delete', __('Delete', 'enwebs-form-builder'), 'bi-trash', 'enfa-btn-danger-light enfa-confirm-entry');
                            ?>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    <?php endif; ?>
    <?php EnForms_Admin::footer(); ?>
</div>
