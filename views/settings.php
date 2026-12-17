<?php
/**
 * Global settings.
 */

if (!defined('ABSPATH')) {
    exit;
}

$enforms_s = EnForms_Settings::all();
$enforms_secret = function ($key) use ($enforms_s) {
    return $enforms_s[$key] !== '' ? __('Saved. Leave empty to keep it.', 'enwebs-form-builder') : '';
};
?>
<div class="wrap enfa">
    <?php EnForms_Admin::header(__('Settings', 'enwebs-form-builder'), __('Spam protection and privacy for every form.', 'enwebs-form-builder'), 'bi-gear'); ?>
    <?php EnForms_Admin::notice(); ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" autocomplete="off">
        <?php wp_nonce_field('enforms_save_settings'); ?>
        <input type="hidden" name="action" value="enforms_save_settings">
        <div class="enfa-cols">
            <div class="enfa-col">
                <section class="enfa-card">
                    <div class="enfa-card-head"><h2><i class="bi bi-shield-check"></i> <?php esc_html_e('Spam protection', 'enwebs-form-builder'); ?></h2></div>
                    <div class="enfa-card-body">
                        <p class="enfa-muted"><?php esc_html_e('Every form already has invisible protection: a trap field for bots and a minimum time to fill it in. Add a CAPTCHA only if spam still gets through.', 'enwebs-form-builder'); ?></p>
                        <div class="enfa-field">
                            <label for="enfa-captcha"><?php esc_html_e('CAPTCHA', 'enwebs-form-builder'); ?></label>
                            <select id="enfa-captcha" name="enforms[captcha]">
                                <option value="" <?php selected($enforms_s['captcha'], ''); ?>><?php esc_html_e('None (invisible protection only)', 'enwebs-form-builder'); ?></option>
                                <option value="turnstile" <?php selected($enforms_s['captcha'], 'turnstile'); ?>>Cloudflare Turnstile</option>
                                <option value="recaptcha" <?php selected($enforms_s['captcha'], 'recaptcha'); ?>>Google reCAPTCHA v2</option>
                                <option value="recaptcha_v3" <?php selected($enforms_s['captcha'], 'recaptcha_v3'); ?>>Google reCAPTCHA v3</option>
                            </select>
                        </div>
                        <div class="enfa-keys" data-captcha="turnstile">
                            <div class="enfa-field"><label for="enfa-ts-site"><?php esc_html_e('Turnstile site key', 'enwebs-form-builder'); ?></label><input type="text" id="enfa-ts-site" name="enforms[turnstile_site]" value="<?php echo esc_attr($enforms_s['turnstile_site']); ?>"></div>
                            <div class="enfa-field"><label for="enfa-ts-secret"><?php esc_html_e('Turnstile secret key', 'enwebs-form-builder'); ?></label><input type="password" id="enfa-ts-secret" name="enforms[turnstile_secret]" placeholder="<?php echo esc_attr($enforms_secret('turnstile_secret')); ?>" autocomplete="new-password"></div>
                        </div>
                        <div class="enfa-keys" data-captcha="recaptcha">
                            <div class="enfa-field"><label for="enfa-rc-site"><?php esc_html_e('reCAPTCHA v2 site key', 'enwebs-form-builder'); ?></label><input type="text" id="enfa-rc-site" name="enforms[recaptcha_site]" value="<?php echo esc_attr($enforms_s['recaptcha_site']); ?>"></div>
                            <div class="enfa-field"><label for="enfa-rc-secret"><?php esc_html_e('reCAPTCHA v2 secret key', 'enwebs-form-builder'); ?></label><input type="password" id="enfa-rc-secret" name="enforms[recaptcha_secret]" placeholder="<?php echo esc_attr($enforms_secret('recaptcha_secret')); ?>" autocomplete="new-password"></div>
                        </div>
                        <div class="enfa-keys" data-captcha="recaptcha_v3">
                            <div class="enfa-field"><label for="enfa-rc3-site"><?php esc_html_e('reCAPTCHA v3 site key', 'enwebs-form-builder'); ?></label><input type="text" id="enfa-rc3-site" name="enforms[recaptcha_v3_site]" value="<?php echo esc_attr($enforms_s['recaptcha_v3_site']); ?>"></div>
                            <div class="enfa-field"><label for="enfa-rc3-secret"><?php esc_html_e('reCAPTCHA v3 secret key', 'enwebs-form-builder'); ?></label><input type="password" id="enfa-rc3-secret" name="enforms[recaptcha_v3_secret]" placeholder="<?php echo esc_attr($enforms_secret('recaptcha_v3_secret')); ?>" autocomplete="new-password"></div>
                        </div>
                    </div>
                </section>
            </div>
            <div class="enfa-col enfa-col-side">
                <section class="enfa-card">
                    <div class="enfa-card-head"><h2><i class="bi bi-incognito"></i> <?php esc_html_e('Privacy', 'enwebs-form-builder'); ?></h2></div>
                    <div class="enfa-card-body">
                        <label class="enfa-check"><input type="checkbox" name="enforms[store_ip]" value="1" <?php checked($enforms_s['store_ip']); ?>> <span><strong><?php esc_html_e('Save the visitor\'s IP address', 'enwebs-form-builder'); ?></strong><small><?php esc_html_e('Useful against abuse. Turn it off if you prefer not to store it.', 'enwebs-form-builder'); ?></small></span></label>
                        <div class="enfa-field">
                            <label for="enfa-days"><?php esc_html_e('Delete entries older than (days)', 'enwebs-form-builder'); ?></label>
                            <input type="number" id="enfa-days" name="enforms[delete_days]" min="0" max="3650" value="<?php echo esc_attr($enforms_s['delete_days']); ?>" class="enfa-short">
                            <p class="enfa-muted"><?php esc_html_e('0 keeps them forever.', 'enwebs-form-builder'); ?></p>
                        </div>
                    </div>
                </section>
                <button type="submit" class="enfa-btn enfa-btn-primary"><i class="bi bi-check2-circle"></i> <?php esc_html_e('Save settings', 'enwebs-form-builder'); ?></button>
            </div>
        </div>
    </form>
    <?php EnForms_Admin::footer(); ?>
</div>
