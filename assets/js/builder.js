/**
 * Enwebs Form Builder builder.
 * Add-ons extend the field panel with: $(document).on('enforms:fieldpanel', function (e, field, $panel, api) {…})
 * and the form panel with 'enforms:formpanel'. api.update(field) re-draws a field and marks the form as changed.
 * 'enforms:defaults' (field) fills a new field of an add-on type, 'enforms:beforeadd' (type) can return false
 * to stop adding it, and 'enforms:preview' (field) returns the canvas HTML of an add-on type.
 */
(function ($) {
    'use strict';

    var cfg = window.enforms_builder_vars;
    if (!cfg) { return; }
    var t = cfg.i18n;
    var form = $.extend(true, {}, cfg.form);
    var selected = null;
    var dirty = false;

    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function newId() { return 'f' + Math.random().toString(36).slice(2, 8); }
    function typeOf(f) { return cfg.types[f.type] || {}; }
    function isLayout(f) { return !!typeOf(f).layout; }
    function find(id) { for (var i = 0; i < form.fields.length; i++) { if (form.fields[i].id === id) { return form.fields[i]; } } return null; }
    function changed() { dirty = true; $('.enfb-status').text(t.unsaved).removeClass('is-ok'); }

    /* ------------------------------------------------------------------ Palette */
    function palette() {
        var $p = $('.enfb-palette').empty();
        $.each(cfg.groups, function (group, label) {
            var $g = $('<div class="enfb-group">').append($('<h3>').text(label));
            var $list = $('<div class="enfb-types">').appendTo($g);
            $.each(cfg.types, function (key, type) {
                if (type.group !== group) { return; }
                $('<button type="button" class="enfb-type">').attr('data-type', key)
                    .html('<i class="bi ' + esc(type.icon) + '"></i><span>' + esc(type.label) + '</span>' + (type.pro ? '<em class="enfb-crown">★</em>' : ''))
                    .appendTo($list);
            });
            $p.append($g);
        });
        if (cfg.proUrl) {
            $p.append('<a class="enfb-pro" href="' + esc(cfg.proUrl) + '"><span>★</span> ' + esc(t.proFields) + ' <u>' + esc(t.proLink) + '</u></a>');
        }
        $('.enfb-type').draggable({
            connectToSortable: '.enfb-fields',
            helper: function () { return $('<div class="enfb-drag">').html($(this).html()); },
            revert: 'invalid',
            appendTo: 'body',
            zIndex: 100000
        });
    }

    function defaults(type) {
        var f = { id: newId(), type: type, label: cfg.types[type].label, required: false, width: 'full', placeholder: '', help: '' };
        if (cfg.types[type].options) { f.options = [1, 2, 3].map(function (n) { return t.option + ' ' + n; }); }
        if (type === 'consent') { f.content = f.label; f.required = true; }
        if (type === 'paragraph') { f.content = ''; f.label = ''; }
        if (type === 'textarea') { f.rows = 4; }
        if (type === 'name') { f.format = 'first_last'; }
        $(document).triggerHandler('enforms:defaults', [f]);
        return f;
    }

    function add(type, index) {
        if ($(document).triggerHandler('enforms:beforeadd', [type]) === false) { return; }
        var f = defaults(type);
        if (typeof index === 'number') { form.fields.splice(index, 0, f); } else { form.fields.push(f); }
        changed();
        render();
        select(f.id);
    }

    /* ------------------------------------------------------------------ Canvas */
    function control(f) {
        var ph = f.placeholder ? ' placeholder="' + esc(f.placeholder) + '"' : '';
        var opts = f.options || [];
        switch (f.type) {
            case 'textarea': return '<textarea rows="' + (f.rows || 4) + '"' + ph + ' disabled></textarea>';
            case 'select': return '<select disabled><option>' + esc(f.placeholder || t.choose) + '</option></select>';
            case 'radio':
            case 'checkbox':
                return '<div class="enf-choices' + (f.inline ? ' is-inline' : '') + '">' + opts.map(function (o) { return '<label class="enf-choice"><input type="' + f.type + '" disabled> <span>' + esc(o) + '</span></label>'; }).join('') + '</div>';
            case 'name':
                if (f.format === 'single') { return '<input type="text"' + ph + ' disabled>'; }
                return '<div class="enf-name-row"><span><input type="text" disabled><small>' + esc(t.firstName) + '</small></span><span><input type="text" disabled><small>' + esc(t.lastName) + '</small></span></div>';
            default:
                var map = { email: 'email', phone: 'tel', number: 'number', url: 'url', date: 'date', time: 'time' };
                return '<input type="' + (map[f.type] || 'text') + '"' + ph + ' value="' + esc(f['default'] && f['default'].indexOf('{') === -1 ? f['default'] : '') + '" disabled>';
        }
    }

    function preview(f) {
        var star = f.required ? ' <span class="enf-req">*</span>' : '';
        var help = f.help && f.type !== 'heading' ? '<small class="enf-help">' + esc(f.help) + '</small>' : '';
        switch (f.type) {
            case 'heading': return '<h3 class="enf-heading">' + esc(f.label) + '</h3>' + (f.help ? '<p class="enf-heading-sub">' + esc(f.help) + '</p>' : '');
            case 'paragraph': return '<div class="enf-paragraph">' + (f.content ? esc(f.content).replace(/\n/g, '<br>') : '<em class="enfb-muted">' + esc(t.content) + '…</em>') + '</div>';
            case 'divider': return '<hr class="enf-divider">';
            case 'hidden': return '<div class="enfb-hidden"><i class="bi bi-eye-slash"></i> ' + esc(f.label) + (f['default'] ? ' = <code>' + esc(f['default']) + '</code>' : '') + '</div>';
            case 'consent':
                return '<label class="enf-choice enf-consent"><input type="checkbox" disabled> <span>' + esc(f.content || f.label).replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a>$1</a>') + star + '</span></label>' + help;
        }
        var custom = $(document).triggerHandler('enforms:preview', [f]);
        if (custom) { return custom; }
        return '<label class="enf-label' + (f.hide_label ? ' enfb-hidden-label' : '') + '">' + esc(f.label) + star + '</label>' + control(f) + help;
    }

    function itemHtml(f) {
        var w = f.width || 'full';
        var type = typeOf(f);
        return '<div class="enfb-item enf-field enf-w-' + (isLayout(f) ? 'full' : esc(w)) + (f.id === selected ? ' is-selected' : '') + '" data-id="' + esc(f.id) + '">'
            + '<div class="enfb-item-bar"><span class="enfb-item-type"><i class="bi ' + esc(type.icon || 'bi-square') + '"></i> ' + esc(type.label || f.type) + '</span>'
            + '<button type="button" class="enfb-dup" title="' + esc(t.duplicate) + '"><i class="bi bi-copy"></i></button>'
            + '<button type="button" class="enfb-del" title="' + esc(t.remove) + '"><i class="bi bi-trash"></i></button></div>'
            + preview(f) + '</div>';
    }

    function render() {
        var $f = $('.enfb-fields');
        if (!form.fields.length) {
            $f.html('<div class="enfb-empty"><i class="bi bi-hand-index"></i><p>' + esc(t.empty) + '</p></div>');
        } else {
            $f.html(form.fields.map(itemHtml).join(''));
        }
        $('.enfb-preview').attr('class', 'enf-wrap enfb-preview enf-theme-' + (form.settings.theme || 'modern'));
        $('.enfb-preview')[0].style.setProperty('--enf-accent', form.settings.accent || '');
        $('.enfb-submit span').text(form.settings.submit_text);
    }

    function redraw(f) {
        var $item = $('.enfb-item[data-id="' + f.id + '"]');
        if ($item.length) { $item.replaceWith(itemHtml(f)); } else { render(); }
    }

    $('.enfb-fields').sortable({
        items: '.enfb-item',
        tolerance: 'pointer',
        placeholder: 'enfb-placeholder',
        forcePlaceholderSize: true,
        receive: function (e, ui) {
            var index = ui.helper.index();
            var type = ui.item.data('type');
            ui.helper.remove();
            add(type, index);
        },
        update: function (e, ui) {
            if (ui.item.hasClass('enfb-type')) { return; }
            var order = $('.enfb-fields .enfb-item').map(function () { return $(this).data('id'); }).get();
            form.fields.sort(function (a, b) { return order.indexOf(a.id) - order.indexOf(b.id); });
            changed();
        }
    });

    $(document).on('click', '.enfb-type', function () {
        var sel = selected ? form.fields.indexOf(find(selected)) + 1 : undefined;
        add($(this).data('type'), sel || undefined);
    });
    $(document).on('click', '.enfb-item', function (e) {
        if ($(e.target).closest('.enfb-dup, .enfb-del').length) { return; }
        select($(this).data('id'));
    });
    $(document).on('click', '.enfb-dup', function () {
        var f = find($(this).closest('.enfb-item').data('id'));
        var copy = $.extend(true, {}, f, { id: newId() });
        form.fields.splice(form.fields.indexOf(f) + 1, 0, copy);
        changed(); render(); select(copy.id);
    });
    $(document).on('click', '.enfb-del', function () {
        var id = $(this).closest('.enfb-item').data('id');
        form.fields = form.fields.filter(function (f) { return f.id !== id; });
        if (selected === id) { selected = null; fieldPanel(); }
        changed(); render();
    });

    /* ------------------------------------------------------------------ Panels */
    function row(label, input, help) {
        return '<div class="enfb-row"><label>' + esc(label) + '</label>' + input + (help ? '<small>' + esc(help) + '</small>' : '') + '</div>';
    }
    function text(prop, value, type) { return '<input type="' + (type || 'text') + '" data-prop="' + prop + '" value="' + esc(value == null ? '' : value) + '">'; }
    function area(prop, value, rows) { return '<textarea data-prop="' + prop + '" rows="' + (rows || 3) + '">' + esc(value || '') + '</textarea>'; }
    function check(prop, value, label) { return '<label class="enfb-check"><input type="checkbox" data-prop="' + prop + '"' + (value ? ' checked' : '') + '> ' + esc(label) + '</label>'; }
    function select(id) {
        selected = id;
        $('.enfb-item').removeClass('is-selected');
        $('.enfb-item[data-id="' + id + '"]').addClass('is-selected');
        tab('field');
        fieldPanel();
    }
    function emailFields(value) {
        var opts = '<option value="">' + esc(t.none) + '</option>';
        form.fields.forEach(function (f) { if (f.type === 'email') { opts += '<option value="' + esc(f.id) + '"' + (value === f.id ? ' selected' : '') + '>' + esc(f.label || f.id) + '</option>'; } });
        return opts;
    }

    function fieldPanel() {
        var $p = $('.enfb-tab[data-tab="field"]').empty();
        var f = selected ? find(selected) : null;
        if (!f) { $p.html('<p class="enfb-hint"><i class="bi bi-hand-index"></i> ' + esc(t.chooseField) + '</p>'); return; }
        var type = typeOf(f);
        var h = '<h3 class="enfb-panel-title"><i class="bi ' + esc(type.icon) + '"></i> ' + esc(type.label) + '</h3>';
        if (f.type !== 'divider' && f.type !== 'paragraph') { h += row(f.type === 'heading' ? t.content : t.label, text('label', f.label)); }
        if (f.type === 'paragraph' || f.type === 'consent') { h += row(t.content, area('content', f.content, 4), f.type === 'consent' ? t.consentHelp : ''); }
        if (!isLayout(f) && ['consent', 'hidden', 'radio', 'checkbox'].indexOf(f.type) === -1) { h += row(t.placeholder, text('placeholder', f.placeholder)); }
        if (type.options) {
            h += row(t.options, area('options', (f.options || []).join('\n'), 5));
            if (f.type !== 'select') { h += check('inline', f.inline, t.inline); }
        }
        if (f.type === 'name') { h += row(t.nameFormat, '<select data-prop="format"><option value="first_last"' + (f.format !== 'single' ? ' selected' : '') + '>' + esc(t.firstLast) + '</option><option value="single"' + (f.format === 'single' ? ' selected' : '') + '>' + esc(t.single) + '</option></select>'); }
        if (f.type === 'number') { h += '<div class="enfb-two">' + row(t.min, text('min', f.min, 'number')) + row(t.max, text('max', f.max, 'number')) + '</div>'; }
        if (f.type === 'text' || f.type === 'textarea') { h += row(t.maxChars, text('max', f.max, 'number')); }
        if (f.type === 'textarea') { h += row(t.rows, text('rows', f.rows, 'number')); }
        if (f.type !== 'divider' && f.type !== 'paragraph' && f.type !== 'hidden') { h += row(f.type === 'heading' ? t.help : t.help, text('help', f.help)); }
        if (!isLayout(f) && f.type !== 'hidden') {
            h += check('required', f.required, t.required);
            if (f.type !== 'consent') { h += check('hide_label', f.hide_label, t.hideLabel); }
            h += row(t.width, '<div class="enfb-widths">' + [['full', t.full], ['half', t.half], ['third', t.third], ['two-thirds', t.twoThirds]].map(function (w) {
                return '<button type="button" data-width="' + w[0] + '" class="' + ((f.width || 'full') === w[0] ? 'is-active' : '') + '">' + esc(w[1]) + '</button>';
            }).join('') + '</div>');
        }
        if (!isLayout(f) && ['checkbox', 'consent', 'name'].indexOf(f.type) === -1) { h += row(t.defaultValue, text('default', f['default']), t.defaultHelp); }
        if (f.type !== 'hidden') { h += row(t.css, text('css', f.css)); }
        if (!isLayout(f)) { h += '<div class="enfb-row"><label>' + esc(t.fieldId) + '</label><code class="enfb-id">{field:' + esc(f.id) + '}</code></div>'; }
        $p.html(h);
        $(document).trigger('enforms:fieldpanel', [f, $p, api]);
    }

    $(document).on('input change', '.enfb-tab[data-tab="field"] [data-prop]', function () {
        var f = find(selected);
        if (!f) { return; }
        var prop = $(this).data('prop');
        var v = this.type === 'checkbox' ? this.checked : this.value;
        if (prop === 'options') { v = this.value.split('\n'); }
        f[prop] = v;
        changed();
        redraw(f);
    });
    $(document).on('click', '.enfb-widths button', function () {
        var f = find(selected);
        f.width = $(this).data('width');
        $(this).addClass('is-active').siblings().removeClass('is-active');
        changed(); redraw(f);
    });

    function tagList() {
        var h = '<div class="enfb-tags"><strong>' + esc(t.tags) + '</strong>';
        $.each(cfg.tags, function (tag, label) { h += '<button type="button" class="enfb-tag" data-tag="' + esc(tag) + '" title="' + esc(label) + '">' + esc(tag) + '</button>'; });
        form.fields.forEach(function (f) { if (!isLayout(f)) { h += '<button type="button" class="enfb-tag" data-tag="{field:' + esc(f.id) + '}" title="' + esc(f.label) + '">' + esc(f.label || f.id) + '</button>'; } });
        return h + '</div>';
    }

    function formPanel() {
        var s = form.settings;
        var themes = '';
        $.each(cfg.themes, function (k, l) { themes += '<option value="' + esc(k) + '"' + (s.theme === k ? ' selected' : '') + '>' + esc(l) + '</option>'; });
        var h = row(t.submitText, '<input type="text" data-set="submit_text" value="' + esc(s.submit_text) + '">')
            + row(t.afterSubmit, '<select data-set="success_type"><option value="message"' + (s.success_type !== 'redirect' ? ' selected' : '') + '>' + esc(t.showMessage) + '</option><option value="redirect"' + (s.success_type === 'redirect' ? ' selected' : '') + '>' + esc(t.redirect) + '</option></select>')
            + '<div class="enfb-when" data-when="message">' + row(t.message, '<textarea data-set="success_message" rows="3">' + esc(s.success_message) + '</textarea>') + '<label class="enfb-check"><input type="checkbox" data-set="hide_form"' + (s.hide_form ? ' checked' : '') + '> ' + esc(t.hideForm) + '</label></div>'
            + '<div class="enfb-when" data-when="redirect">' + row(t.redirectUrl, '<input type="url" data-set="redirect_url" value="' + esc(s.redirect_url) + '" placeholder="https://">') + '</div>'
            + row(t.style, '<select data-set="theme">' + themes + '</select>')
            + row(t.accent, '<span class="enfb-color"><input type="color" data-set="accent" value="' + esc(s.accent || '#6d28d9') + '"><button type="button" class="enfb-color-reset">×</button></span>')
            + '<label class="enfb-check"><input type="checkbox" data-set="store_entries"' + (s.store_entries ? ' checked' : '') + '> ' + esc(t.storeEntries) + '</label>';
        var $p = $('.enfb-tab[data-tab="form"]').html(h);
        syncWhen();
        $(document).trigger('enforms:formpanel', [form, $p, api]);
    }

    function emailsPanel() {
        var n = form.settings.notification;
        var c = form.settings.confirmation;
        var h = '<h3 class="enfb-panel-title"><i class="bi bi-envelope-paper"></i> ' + esc(t.notification) + '</h3>'
            + '<label class="enfb-check"><input type="checkbox" data-mail="notification.enabled"' + (n.enabled ? ' checked' : '') + '> ' + esc(t.notificationOn) + '</label>'
            + row(t.sendTo, '<input type="text" data-mail="notification.to" value="' + esc(n.to) + '">')
            + row(t.subject, '<input type="text" data-mail="notification.subject" value="' + esc(n.subject) + '">')
            + row(t.replyTo, '<select data-mail="notification.reply_to">' + emailFields(n.reply_to) + '</select>')
            + row(t.fromName, '<input type="text" data-mail="notification.from_name" value="' + esc(n.from_name) + '">')
            + row(t.message, '<textarea data-mail="notification.message" rows="4">' + esc(n.message) + '</textarea>')
            + '<h3 class="enfb-panel-title"><i class="bi bi-reply"></i> ' + esc(t.confirmation) + '</h3>'
            + '<label class="enfb-check"><input type="checkbox" data-mail="confirmation.enabled"' + (c.enabled ? ' checked' : '') + '> ' + esc(t.confirmationOn) + '</label>'
            + row(t.toField, '<select data-mail="confirmation.to">' + emailFields(c.to) + '</select>')
            + row(t.subject, '<input type="text" data-mail="confirmation.subject" value="' + esc(c.subject) + '">')
            + row(t.message, '<textarea data-mail="confirmation.message" rows="6">' + esc(c.message) + '</textarea>')
            + tagList();
        $('.enfb-tab[data-tab="emails"]').html(h);
    }

    function syncWhen() {
        var type = form.settings.success_type === 'redirect' ? 'redirect' : 'message';
        $('.enfb-when').each(function () { this.hidden = $(this).data('when') !== type; });
    }

    $(document).on('input change', '[data-set]', function () {
        var key = $(this).data('set');
        form.settings[key] = this.type === 'checkbox' ? this.checked : this.value;
        if (key === 'success_type') { syncWhen(); }
        changed(); render();
    });
    $(document).on('click', '.enfb-color-reset', function () { form.settings.accent = ''; $(this).prev().val('#6d28d9'); changed(); render(); });
    $(document).on('input change', '[data-mail]', function () {
        var path = $(this).data('mail').split('.');
        form.settings[path[0]][path[1]] = this.type === 'checkbox' ? this.checked : this.value;
        changed();
    });

    var lastText = null;
    $(document).on('focus', '.enfb-tab textarea, .enfb-tab input[type=text]', function () { lastText = this; });
    $(document).on('click', '.enfb-tag', function () {
        var el = lastText || $('[data-mail="notification.message"]')[0];
        var tag = $(this).data('tag');
        var start = el.selectionStart || el.value.length;
        el.value = el.value.slice(0, start) + tag + el.value.slice(el.selectionEnd || start);
        $(el).trigger('change').trigger('focus');
    });

    function tab(name) {
        $('.enfb-tabs button').removeClass('is-active').filter('[data-tab="' + name + '"]').addClass('is-active');
        $('.enfb-tab').removeClass('is-active').filter('[data-tab="' + name + '"]').addClass('is-active');
        if (name === 'emails') { emailsPanel(); }
    }
    $(document).on('click', '.enfb-tabs button', function () { tab($(this).data('tab')); });

    /* ------------------------------------------------------------------ Saving */
    function save() {
        form.title = $('.enfb-title').val();
        var $b = $('.enfb-save').prop('disabled', true);
        $('.enfb-status').text(t.saving).removeClass('is-ok is-bad');
        form.fields.forEach(function (f) { if (f.options) { f.options = f.options.map(function (o) { return o.trim(); }).filter(Boolean); } });
        $.post(cfg.ajaxurl, { action: 'enforms_save_form', nonce: cfg.nonce, form: JSON.stringify(form).replace(/[<>&%]/g, function (c) { return '\\u' + ('000' + c.charCodeAt(0).toString(16)).slice(-4); }) }).done(function (res) {
            if (res.success) {
                form = res.data.form;
                dirty = false;
                $('.enfb-status').text(t.saved).addClass('is-ok');
                render();
                if (selected) { fieldPanel(); }
            } else {
                $('.enfb-status').text((res.data && res.data.message) || t.error).addClass('is-bad');
            }
        }).fail(function () { $('.enfb-status').text(t.error).addClass('is-bad'); }).always(function () { $b.prop('disabled', false); });
    }
    $('.enfb-save').on('click', save);
    $('.enfb-title').on('input', changed);
    $(document).on('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); }
    });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = t.unsaved; } });

    var api = {
        form: function () { return form; },
        update: function (f) { changed(); redraw(f); },
        changed: changed,
        render: render,
        select: select,
        palette: palette
    };
    window.enforms_builder = api;

    // On DOM ready, so add-ons loaded after this file have hooked their events.
    $(function () {
        palette();
        render();
        fieldPanel();
        formPanel();
    });
})(jQuery);
