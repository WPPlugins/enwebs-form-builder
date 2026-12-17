/* Enwebs Form Builder block. */
(function (wp) {
    'use strict';

    var el = wp.element.createElement;
    var cfg = window.enforms_block_vars || { forms: [], i18n: {} };
    var t = cfg.i18n;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var useBlockProps = wp.blockEditor.useBlockProps;
    var PanelBody = wp.components.PanelBody;
    var SelectControl = wp.components.SelectControl;
    var ToggleControl = wp.components.ToggleControl;
    var Placeholder = wp.components.Placeholder;
    var ServerSideRender = wp.serverSideRender;

    var options = [{ value: 0, label: t.choose }].concat(cfg.forms);

    wp.blocks.registerBlockType('enforms/form', {
        apiVersion: 3,
        title: t.title,
        icon: 'feedback',
        category: 'widgets',
        attributes: {
            formId: { type: 'number', default: 0 },
            showTitle: { type: 'boolean', default: false }
        },
        edit: function (props) {
            var a = props.attributes;
            var blockProps = useBlockProps();
            var select = el(SelectControl, {
                label: t.form,
                value: a.formId,
                options: options,
                onChange: function (v) { props.setAttributes({ formId: parseInt(v, 10) || 0 }); }
            });
            var inspector = el(InspectorControls, {}, el(PanelBody, { title: t.form },
                select,
                el(ToggleControl, { label: t.showTitle, checked: a.showTitle, onChange: function (v) { props.setAttributes({ showTitle: v }); } })
            ));
            if (!a.formId) {
                return el('div', blockProps, inspector, el(Placeholder, { icon: 'feedback', label: t.title, instructions: cfg.forms.length ? t.choose : t.none },
                    cfg.forms.length ? select : el('a', { className: 'components-button is-primary', href: cfg.newUrl, target: '_blank' }, t.create)
                ));
            }
            return el('div', blockProps, inspector, el('div', { style: { pointerEvents: 'none' } }, el(ServerSideRender, { block: 'enforms/form', attributes: a })));
        },
        save: function () { return null; }
    });
})(window.wp);
