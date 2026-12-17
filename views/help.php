<?php
/**
 * Help.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap enfa">
    <?php EnForms_Admin::header(__('Help', 'enwebs-form-builder'), __('Build, publish and manage your forms.', 'enwebs-form-builder'), 'bi-question-circle'); ?>
    <section class="enfa-card">
        <div class="enfa-card-head"><h2><i class="bi bi-book"></i> <?php esc_html_e('Full documentation', 'enwebs-form-builder'); ?></h2></div>
        <div class="enfa-card-body">
            <p><?php esc_html_e('Step-by-step guides for every feature, with examples, on our documentation site.', 'enwebs-form-builder'); ?></p>
            <a class="enfa-btn enfa-btn-primary" href="https://docs.xcodevs.com/enwebs-form-builder" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right"></i> <?php esc_html_e('Open the documentation', 'enwebs-form-builder'); ?></a>
        </div>
    </section>
    <div class="enfa-cols">
        <div class="enfa-col">
            <section class="enfa-card">
                <div class="enfa-card-head"><h2><i class="bi bi-rocket-takeoff"></i> <?php esc_html_e('Getting started', 'enwebs-form-builder'); ?></h2></div>
                <div class="enfa-card-body">
                    <ol class="enfa-steps">
                        <li><?php esc_html_e('Enwebs Form Builder › Add new: choose a template or a blank form.', 'enwebs-form-builder'); ?></li>
                        <li><?php esc_html_e('Click or drag fields from the left. Click a field to change its label, options and width; drag it to reorder.', 'enwebs-form-builder'); ?></li>
                        <li><?php esc_html_e('In the Emails tab choose who receives each entry, and turn on the auto-reply if you want.', 'enwebs-form-builder'); ?></li>
                        <li><?php esc_html_e('Save and add the form to a page: with the "Enwebs Form Builder" block or the shortcode [enform id="…"]. In Elementor, Divi, Beaver Builder, Bricks and WPBakery look for the "Enwebs Form Builder" element.', 'enwebs-form-builder'); ?></li>
                    </ol>
                </div>
            </section>
            <section class="enfa-card">
                <div class="enfa-card-head"><h2><i class="bi bi-braces"></i> <?php esc_html_e('Smart tags', 'enwebs-form-builder'); ?></h2></div>
                <div class="enfa-card-body">
                    <p class="enfa-muted"><?php esc_html_e('Use them in email subjects and messages, and in the success message:', 'enwebs-form-builder'); ?></p>
                    <dl class="enfa-tags-help">
                        <?php foreach (EnForms_Tags::list_tags() as $enforms_tag => $enforms_label) : ?>
                            <dt><code><?php echo esc_html($enforms_tag); ?></code></dt><dd><?php echo esc_html($enforms_label); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                    <p class="enfa-muted"><?php esc_html_e('Default values of fields also accept {user_email}, {user_name}, {page_title}, {page_url} and {query:param} (prefill from the page address, e.g. ?plan=pro).', 'enwebs-form-builder'); ?></p>
                </div>
            </section>
        </div>
        <div class="enfa-col enfa-col-side">
            <section class="enfa-card">
                <div class="enfa-card-head"><h2><i class="bi bi-chat-square-dots"></i> <?php esc_html_e('Questions', 'enwebs-form-builder'); ?></h2></div>
                <div class="enfa-card-body">
                    <dl class="enfa-faq">
                        <dt><?php esc_html_e('I don\'t receive the emails.', 'enwebs-form-builder'); ?></dt>
                        <dd><?php esc_html_e('Entries are always saved in Enwebs Form Builder › Entries. For reliable emails, send them through SMTP with our free EnMail SMTP plugin.', 'enwebs-form-builder'); ?></dd>
                        <dt><?php esc_html_e('I get spam.', 'enwebs-form-builder'); ?></dt>
                        <dd><?php esc_html_e('Add Cloudflare Turnstile (free and invisible for most visitors) in Settings.', 'enwebs-form-builder'); ?></dd>
                        <dt><?php esc_html_e('Does it work with page cache?', 'enwebs-form-builder'); ?></dt>
                        <dd><?php esc_html_e('Yes. Forms don\'t depend on values that expire, so cached pages keep working.', 'enwebs-form-builder'); ?></dd>
                        <dt><?php esc_html_e('And without JavaScript?', 'enwebs-form-builder'); ?></dt>
                        <dd><?php esc_html_e('Forms still work: the page reloads and shows the result.', 'enwebs-form-builder'); ?></dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
    <?php EnForms_Admin::footer(); ?>
</div>
