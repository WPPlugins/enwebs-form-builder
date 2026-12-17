/*
 * Enwebs Form Builder - sending forms without reloading the page.
 * Add-ons use window.enforms (localErrors, showErrors, clearErrors) and the events
 * 'enforms:errors' (detail.errors, before they are shown) and 'enforms:sent' on the form.
 * Fields hidden with the "hidden" attribute are skipped.
 */
(function () {
    'use strict';

    var cfg = window.enforms_vars || {};
    var t = cfg.i18n || {};
    var loaded = Date.now();

    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function setError(field, message) {
        if (!field) { return; }
        var box = field.querySelector('.enf-error');
        field.classList.toggle('has-error', !!message);
        if (box) { box.textContent = message || ''; }
    }

    function clearErrors(form) {
        $$('.enf-field', form).forEach(function (f) { setError(f, ''); });
        form.querySelector('.enf-message').innerHTML = '';
    }

    // Quick checks before sending; the server checks everything again.
    function localErrors(form, root) {
        var errors = {};
        $$('.enf-field[data-field]', root || form).forEach(function (f) {
            if (f.hidden || f.closest('[hidden]:not(.enf-step)')) { return; }
            var id = f.getAttribute('data-field');
            if (f.hasAttribute('data-required-group')) {
                if (!f.querySelector('input:checked')) { errors[id] = t.required; }
                return;
            }
            $$('input[required], select[required], textarea[required]', f).forEach(function (input) {
                if (errors[id]) { return; }
                if ((input.type === 'checkbox' || input.type === 'radio') ? !f.querySelector('input[name="' + input.name + '"]:checked') : !input.value.trim()) {
                    errors[id] = t.required;
                } else if (input.value && input.validity && !input.validity.valid) {
                    errors[id] = input.validationMessage;
                }
            });
        });
        return errors;
    }

    function showErrors(form, errors) {
        var first = null;
        form.dispatchEvent(new CustomEvent('enforms:errors', { bubbles: true, detail: { errors: errors } }));
        Object.keys(errors).forEach(function (id) {
            var field = form.querySelector('.enf-field[data-field="' + id + '"]');
            setError(field, errors[id]);
            if (!first && field) { first = field; }
        });
        if (first) {
            var input = first.querySelector('input, select, textarea');
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (input) { setTimeout(function () { input.focus({ preventScroll: true }); }, 300); }
        }
    }

    function notice(form, text) {
        form.querySelector('.enf-message').innerHTML = '';
        var p = document.createElement('p');
        p.className = 'enf-notice is-error';
        p.textContent = text;
        form.querySelector('.enf-message').appendChild(p);
    }

    /* CAPTCHA */
    function renderCaptcha(form) {
        var el = form.querySelector('.enf-captcha');
        if (!el || el.dataset.rendered || !cfg.captcha) { return; }
        if (cfg.captcha.provider === 'turnstile' && window.turnstile) {
            el.dataset.rendered = window.turnstile.render(el, { sitekey: cfg.captcha.site });
        } else if (cfg.captcha.provider === 'recaptcha' && window.grecaptcha && window.grecaptcha.render) {
            el.dataset.rendered = String(window.grecaptcha.render(el, { sitekey: cfg.captcha.site }));
        }
    }
    function resetCaptcha(form) {
        var el = form.querySelector('.enf-captcha');
        if (!el || !el.dataset.rendered) { return; }
        try {
            if (cfg.captcha.provider === 'turnstile') { window.turnstile.reset(el.dataset.rendered); } else { window.grecaptcha.reset(Number(el.dataset.rendered)); }
        } catch (e) { /* ignore */ }
    }
    function v3(form) {
        var input = form.querySelector('.enf-v3');
        if (!input || !window.grecaptcha) { return Promise.resolve(); }
        return new Promise(function (resolve) {
            window.grecaptcha.ready(function () {
                window.grecaptcha.execute(cfg.captcha.site, { action: 'submit' }).then(function (token) { input.value = token; resolve(); }, resolve);
            });
        });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('.enf-form');
        if (!form || !window.fetch || !window.FormData) { return; }
        e.preventDefault();
        clearErrors(form);
        var errors = localErrors(form);
        if (Object.keys(errors).length) {
            notice(form, t.fix);
            showErrors(form, errors);
            return;
        }
        var button = form.querySelector('.enf-submit');
        button.classList.add('is-busy');
        button.disabled = true;
        form.querySelector('[name="enf_time"]').value = Math.round((Date.now() - loaded) / 1000);
        v3(form).then(function () {
            var data = new FormData(form);
            return fetch(cfg.ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' });
        }).then(function (r) { return r.json(); }).then(function (res) {
            var d = res.data || {};
            if (res.success) {
                if (d.redirect) { window.location.href = d.redirect; return; }
                var success = document.createElement('div');
                success.className = 'enf-success';
                success.setAttribute('role', 'status');
                success.innerHTML = d.message;
                if (d.hide) {
                    form.replaceWith(success);
                } else {
                    form.reset();
                    form.querySelector('.enf-message').appendChild(success);
                }
                success.scrollIntoView({ behavior: 'smooth', block: 'center' });
                form.dispatchEvent(new CustomEvent('enforms:sent', { bubbles: true }));
                return;
            }
            notice(form, d.message || t.error);
            if (d.errors) { showErrors(form, d.errors); }
            resetCaptcha(form);
        }).catch(function () {
            notice(form, t.error);
        }).then(function () {
            button.classList.remove('is-busy');
            button.disabled = false;
        });
    });

    // Clear a field's error while the visitor fixes it.
    document.addEventListener('input', function (e) {
        var field = e.target.closest && e.target.closest('.enf-field.has-error');
        if (field) { setError(field, ''); }
    });

    window.enforms = { localErrors: localErrors, showErrors: showErrors, clearErrors: clearErrors, notice: notice };

    function init() { $$('.enf-form').forEach(renderCaptcha); }
    if (document.readyState === 'complete') { init(); } else { window.addEventListener('load', init); }
})();
