<?php
/**
 * Allowed HTML for escaping late with wp_kses(): the gold crown SVG, the admin and form markup
 * of this plugin, and full pages.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Kses {

    /**
     * Attributes every tag may have.
     */
    private static function common() {
        return array(
            'class' => true, 'id' => true, 'style' => true, 'title' => true, 'role' => true, 'lang' => true, 'dir' => true,
            'hidden' => true, 'tabindex' => true, 'data-*' => true,
            'aria-hidden' => true, 'aria-label' => true, 'aria-labelledby' => true, 'aria-describedby' => true, 'aria-live' => true,
            'aria-expanded' => true, 'aria-controls' => true, 'aria-current' => true, 'aria-pressed' => true, 'aria-selected' => true,
            'aria-checked' => true, 'aria-modal' => true, 'aria-required' => true, 'aria-invalid' => true, 'aria-valuenow' => true,
            'aria-valuemin' => true, 'aria-valuemax' => true,
        );
    }

    /**
     * Inline SVG icons (the gold crown of Pro features and small charts).
     */
    public static function svg() {
        $c = self::common();
        $shape = $c + array('d' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'stroke-dasharray' => true, 'opacity' => true, 'transform' => true, 'x' => true, 'y' => true, 'x1' => true, 'x2' => true, 'y1' => true, 'y2' => true, 'cx' => true, 'cy' => true, 'r' => true, 'rx' => true, 'ry' => true, 'width' => true, 'height' => true, 'points' => true, 'text-anchor' => true, 'dominant-baseline' => true, 'font-size' => true, 'font-weight' => true, 'offset' => true, 'stop-color' => true, 'stop-opacity' => true);
        return array(
            'svg' => $shape + array('viewbox' => true, 'xmlns' => true, 'focusable' => true, 'preserveaspectratio' => true),
            'g' => $shape, 'path' => $shape, 'circle' => $shape, 'ellipse' => $shape, 'rect' => $shape, 'line' => $shape,
            'polyline' => $shape, 'polygon' => $shape, 'text' => $shape, 'tspan' => $shape, 'defs' => $shape,
            'lineargradient' => $shape + array('gradientunits' => true), 'stop' => $shape, 'title' => $c,
        );
    }

    /**
     * Admin screens and front-end forms: post content, form controls and SVG.
     */
    public static function ui() {
        $c = self::common();
        $html = wp_kses_allowed_html('post');
        foreach ($html as $tag => $attrs) {
            $html[$tag] = (is_array($attrs) ? $attrs : array()) + $c;
        }
        $field = $c + array('name' => true, 'value' => true, 'type' => true, 'placeholder' => true, 'required' => true, 'disabled' => true, 'readonly' => true, 'checked' => true, 'selected' => true, 'multiple' => true, 'min' => true, 'max' => true, 'step' => true, 'minlength' => true, 'maxlength' => true, 'pattern' => true, 'size' => true, 'rows' => true, 'cols' => true, 'autocomplete' => true, 'inputmode' => true, 'accept' => true, 'form' => true, 'for' => true, 'list' => true, 'spellcheck' => true, 'enterkeyhint' => true);
        $html['form'] = $c + array('action' => true, 'method' => true, 'enctype' => true, 'target' => true, 'novalidate' => true, 'name' => true, 'autocomplete' => true);
        foreach (array('input', 'select', 'option', 'optgroup', 'textarea', 'button', 'label', 'fieldset', 'legend', 'output', 'datalist', 'progress', 'meter') as $tag) {
            $html[$tag] = (isset($html[$tag]) && is_array($html[$tag]) ? $html[$tag] : array()) + $field + array('label' => true);
        }
        $html['time'] = $c + array('datetime' => true);
        $html['canvas'] = $c + array('width' => true, 'height' => true);
        /**
         * Filters the HTML allowed in admin screens and front-end forms (add-ons add the tags of their fields).
         *
         * @param array $html Allowed tags and attributes for wp_kses().
         */
        return (array) apply_filters('enforms_allowed_html', array_merge($html, self::svg()));
    }

    /**
     * A whole HTML page (public pages printed by the plugin itself).
     */
    public static function page() {
        $c = self::common();
        return array_merge(self::ui(), array(
            'html' => $c, 'head' => $c, 'body' => $c, 'title' => $c, 'style' => $c + array('media' => true),
            'meta' => $c + array('charset' => true, 'name' => true, 'content' => true, 'http-equiv' => true),
            'link' => $c + array('rel' => true, 'href' => true, 'media' => true, 'type' => true),
        ));
    }
}
