<?php
/**
 * A screen of the Enwebs Suite Pro add-on, shown while it is not installed.
 * No Pro feature is included in this plugin. Expects $enforms_screen.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap enfa">
    <?php EnForms_Admin::header($enforms_screen['menu'], $enforms_screen['title'], $enforms_screen['icon'], true); ?>
<?php if (isset($enforms_screen['icon']) && $enforms_screen['icon'] === 'bi-gem') : ?>
    <?php include __DIR__ . '/suite.php'; ?>
<?php else : ?>
    <div class="enfa-teaser">
        <div class="enfa-teaser-preview" aria-hidden="true">
            <?php foreach ($enforms_screen['tiles'] as $enforms_tile) : ?>
                <div class="enfa-card enfa-teaser-tile"><span></span><strong><?php echo esc_html($enforms_tile); ?></strong><i></i><i></i><b></b></div>
            <?php endforeach; ?>
        </div>
        <div class="enfa-teaser-card">
            <span class="enfa-teaser-crown" aria-hidden="true"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M2.5 7.5l5 4.2L12 4l4.5 7.7 5-4.2-2 11H4.5z M4.6 20h14.8v1.8H4.6z"/></svg></span>
            <span class="enfa-teaser-kicker"><?php esc_html_e('Enwebs Suite Pro add-on', 'enwebs-form-builder'); ?></span>
            <h2><?php echo esc_html($enforms_screen['title']); ?></h2>
            <ul>
                <?php foreach ($enforms_screen['points'] as $enforms_point) : ?>
                    <li><?php echo esc_html($enforms_point); ?></li>
                <?php endforeach; ?>
            </ul>
            <a class="enfa-teaser-buy" href="<?php echo esc_url(EnForms_Admin::PRO_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get Enwebs Suite Pro', 'enwebs-form-builder'); ?></a>
            <p class="enfa-teaser-note"><?php esc_html_e('Enwebs Suite Pro is a separate plugin. Already bought it? Download it from your account and upload it in Plugins › Add New.', 'enwebs-form-builder'); ?> <a href="<?php echo esc_url(admin_url('plugin-install.php?tab=upload')); ?>"><?php esc_html_e('Upload plugin', 'enwebs-form-builder'); ?></a></p>
        </div>
    </div>
    <?php EnForms_Admin::footer(); ?>
</div>
<?php endif; ?>
