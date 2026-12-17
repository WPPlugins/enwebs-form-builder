<?php
/**
 * Enwebs Suite Pro: what the add-on adds to Enwebs Form Builder and to every other Enwebs plugin.
 * Information only: no Pro feature is included in this plugin.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('is_plugin_active')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$enforms_suite_features = array();
foreach (EnForms_Admin::pro_screens() as $enforms_suite_s) {
    if (isset($enforms_suite_s['icon']) && $enforms_suite_s['icon'] !== 'bi-gem') {
        $enforms_suite_features[] = array($enforms_suite_s['icon'], $enforms_suite_s['menu'], $enforms_suite_s['title']);
    }
}
$enforms_suite_plugins = array(
    'admin' => array('EnAdmin UI Theme', 'enadmin-ui-theme', 'enadmin-ui-theme/enadmin-ui-theme.php', 'bi-palette', __('13 premium admin templates, menu editor, role profiles, dashboard builder and full white label', 'enwebs-form-builder')),
    'migrate' => array('EnMigrate Pro', 'enmigrate-pro', 'enmigrate-pro/enmigrate-pro.php', 'bi-cloud-arrow-up', __('Backups to Google Drive, Dropbox, OneDrive and S3, unlimited schedules, encryption and staging sites', 'enwebs-form-builder')),
    'login' => array('EnLogin Variants', 'enlogin-variants', 'enlogin-variants/enlogin-variants.php', 'bi-person-lock', __('10 more login designs, social login, two-step verification, login modals and login security', 'enwebs-form-builder')),
    'mail' => array('EnMail SMTP', 'enmail-smtp', 'enmail-smtp/enmail-smtp.php', 'bi-envelope-at', __('12 email APIs, a backup connection, a full email log with resend and failure alerts', 'enwebs-form-builder')),
    'speed' => array('EnSpeed', 'enspeed', 'enspeed/enspeed.php', 'bi-lightning-charge', __('Delay JavaScript, AVIF images, local Google Fonts, video facades, CDN and Cloudflare', 'enwebs-form-builder')),
    'cookies' => array('EnCookies', 'encookies', 'encookies/encookies.php', 'bi-cookie', __('Cookie scanner, rules by country, consent statistics and more banner designs', 'enwebs-form-builder')),
    'shield' => array('EnShield', 'enshield', 'enshield/enshield.php', 'bi-shield-check', __('Early firewall, country blocking, IP reputation, file monitoring and instant alerts', 'enwebs-form-builder')),
    'marketing' => array('EnMarketing Sending', 'enmarketing-sending', 'enmarketing/enmarketing.php', 'bi-megaphone', __('SMS and WhatsApp campaigns with 14 providers, replies inbox and campaigns through email APIs', 'enwebs-form-builder')),
    'forms' => array('Enwebs Form Builder', 'enwebs-form-builder', 'enwebs-form-builder/enwebs-form-builder.php', 'bi-ui-checks-grid', __('Conditional logic, multi-step forms, file and signature fields, webhooks, Mailchimp and Brevo', 'enwebs-form-builder')),
    'seo' => array('EnSEO', 'enseo', 'enseo/enseo.php', 'bi-search', __('Rich results schema, local business, redirects with a 404 log, content analysis and Search Console', 'enwebs-form-builder')),
    'booking' => array('EnBooking', 'enbooking', 'enbooking/enbooking.php', 'bi-calendar-check', __('13 more payment gateways, deposits, coupons, SMS reminders, staff and calendar sync', 'enwebs-form-builder')),
    'popups' => array('EnPopups', 'enpopups', 'enpopups/enpopups.php', 'bi-window-stack', __('10 designs, countdown timers, a spin-to-win wheel, A/B tests and advanced targeting', 'enwebs-form-builder')),
    'stats' => array('EnStats', 'enstats', 'enstats/enstats.php', 'bi-graph-up', __('Goals and funnels, WooCommerce revenue, campaign results and email reports', 'enwebs-form-builder')),
    'documents' => array('EnDocuments', 'endocuments', 'endocuments/endocuments.php', 'bi-file-earmark-text', __('Several signers in order, reminders, SMS code and fingerprint checks, payment on signing and recurring invoices', 'enwebs-form-builder')),
);
$enforms_suite_url = 'https://dev.xcodevs.com/products/enwebs-pro';
?>
<div class="enfa-suite">
    <?php if (true) : ?>
        <section class="enfa-suite-hero">
            <div class="enfa-suite-hero-text">
                <span class="enfa-suite-badge"><i class="bi bi-gem" aria-hidden="true"></i> Enwebs Suite Pro</span>
                <h2><?php esc_html_e('One license, every Pro feature', 'enwebs-form-builder'); ?></h2>
                <p><?php
                /* translators: 1: name of this plugin, 2: number of plugins */
                echo esc_html(sprintf(__('Enwebs Suite Pro unlocks the Pro features of %1$s and of every other Enwebs plugin you install: %2$d plugins, one license.', 'enwebs-form-builder'), 'Enwebs Form Builder', count($enforms_suite_plugins)));
                ?></p>
                <a class="enfa-suite-buy" href="<?php echo esc_url($enforms_suite_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get Enwebs Suite Pro', 'enwebs-form-builder'); ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <p class="enfa-suite-note"><?php esc_html_e('Install it next to your Enwebs plugins and activate your license key. Your settings are kept. Includes automatic updates and priority support.', 'enwebs-form-builder'); ?> <a href="<?php echo esc_url(admin_url('plugin-install.php?tab=upload')); ?>"><?php esc_html_e('Already bought it? Upload the plugin', 'enwebs-form-builder'); ?></a></p>
            </div>
            <div class="enfa-suite-mosaic" aria-hidden="true">
                <?php foreach ($enforms_suite_plugins as $enforms_suite_p) : ?>
                    <span><i class="bi <?php echo esc_attr($enforms_suite_p[3]); ?>"></i></span>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($enforms_suite_features) : ?>
        <h2 class="enfa-suite-title"><?php
        /* translators: %s: name of this plugin */
        echo esc_html(sprintf(__('What Pro adds to %s', 'enwebs-form-builder'), 'Enwebs Form Builder'));
        ?></h2>
        <div class="enfa-suite-features">
            <?php foreach ($enforms_suite_features as $enforms_suite_f) : ?>
                <section class="enfa-suite-card">
                    <span class="enfa-suite-icon"><i class="bi <?php echo esc_attr($enforms_suite_f[0]); ?>" aria-hidden="true"></i></span>
                    <h3><?php echo esc_html($enforms_suite_f[1]); ?></h3>
                    <p><?php echo esc_html($enforms_suite_f[2]); ?></p>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="enfa-suite-title"><?php esc_html_e('Every Enwebs plugin, one license', 'enwebs-form-builder'); ?></h2>
    <p class="enfa-suite-lead"><?php esc_html_e('The free plugins are complete on their own. With Enwebs Suite Pro each one you install gets its Pro features, marked with a gold crown in its menu.', 'enwebs-form-builder'); ?></p>
    <div class="enfa-suite-plugins">
        <?php foreach ($enforms_suite_plugins as $enforms_suite_key => $enforms_suite_p) : ?>
            <?php
            $enforms_suite_this = $enforms_suite_key === 'forms';
            $enforms_suite_on = $enforms_suite_this || is_plugin_active($enforms_suite_p[2]);
            ?>
            <section class="enfa-suite-plugin<?php echo $enforms_suite_this ? ' is-this' : ''; ?>">
                <div class="enfa-suite-plugin-head">
                    <span class="enfa-suite-icon"><i class="bi <?php echo esc_attr($enforms_suite_p[3]); ?>" aria-hidden="true"></i></span>
                    <h3><?php echo esc_html($enforms_suite_p[0]); ?></h3>
                </div>
                <p><?php echo esc_html($enforms_suite_p[4]); ?></p>
                <div class="enfa-suite-plugin-foot">
                    <?php if ($enforms_suite_this) : ?>
                        <span class="enfa-suite-tag is-this"><i class="bi bi-star-fill" aria-hidden="true"></i> <?php esc_html_e('This plugin', 'enwebs-form-builder'); ?></span>
                    <?php elseif ($enforms_suite_on) : ?>
                        <span class="enfa-suite-tag is-on"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?php esc_html_e('Installed', 'enwebs-form-builder'); ?></span>
                    <?php else : ?>
                        <a class="enfa-suite-get" href="<?php echo esc_url('https://enwebs.net/free-tools/' . $enforms_suite_p[1]); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Get the free plugin', 'enwebs-form-builder'); ?> <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <section class="enfa-suite-strip">
        <div>
            <strong><?php esc_html_e('One price for all of them', 'enwebs-form-builder'); ?></strong>
            <span><?php esc_html_e('Plans for 1 site, 3 sites or unlimited sites, with updates and support.', 'enwebs-form-builder'); ?></span>
        </div>
        <a class="enfa-suite-buy" href="<?php echo esc_url($enforms_suite_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See plans', 'enwebs-form-builder'); ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </section>
</div>
