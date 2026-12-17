/* Enwebs Form Builder - Divi 5 module for the Visual Builder (no build step). */
(function () {
    'use strict';

    var vendor = window.vendor || {};
    var divi = window.divi || {};
    if (!vendor.React || !vendor.wp || !divi.moduleLibrary || !divi.module) { return; }
    var React = vendor.React;
    var h = React.createElement;
    var data = window.EnformsDivi5Data || {};
    var t = data.i18n || {};

    function Preview(props) {
        var state = React.useState('');
        var html = state[0];
        var setHtml = state[1];
        React.useEffect(function () {
            if (!props.formId) { setHtml(''); return undefined; }
            var live = true;
            window.fetch(data.rest + props.formId + (data.rest.indexOf('?') === -1 ? '?' : '&') + 'title=' + (props.showTitle === 'on' ? 1 : 0), { credentials: 'same-origin', headers: { 'X-WP-Nonce': data.nonce } })
                .then(function (r) { return r.json(); })
                .then(function (res) { if (live) { setHtml(res && res.html ? res.html : ''); } })
                .catch(function () { if (live) { setHtml(''); } });
            return function () { live = false; };
        }, [props.formId, props.showTitle]);
        var empty = '<p class="enf-missing" style="padding:20px;border:1px dashed #c4b5fd;border-radius:10px;text-align:center">' + (props.formId ? (t.loading || '') : (t.choose || '')) + '</p>';
        return h('div', { className: 'enforms-divi5-preview', dangerouslySetInnerHTML: { __html: html || empty } });
    }

    function Edit(props) {
        var a = props.attrs || {};
        var form = (a.form && a.form.advanced) || {};
        var formId = form.formId && form.formId.desktop ? form.formId.desktop.value : '';
        var showTitle = form.showTitle && form.showTitle.desktop ? form.showTitle.desktop.value : 'off';
        return h(divi.module.ModuleContainer, { attrs: props.attrs, elements: props.elements, id: props.id, name: props.name },
            props.elements.styleComponents({ attrName: 'module' }),
            h('div', { className: 'et_pb_module_inner' }, h(Preview, { formId: formId, showTitle: showTitle })));
    }

    var registered = false;
    function register() {
        if (registered || !data.metadata) { return; }
        registered = true;
        divi.moduleLibrary.registerModule(data.metadata, { renderers: { edit: Edit }, placeholderContent: {}, conversionOutline: data.conversionOutline || {} });
    }
    vendor.wp.hooks.addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'enforms/divi-form', register);
    if (vendor.wp.data && vendor.wp.data.select && vendor.wp.data.select('divi/module-library')) { register(); }
})();
