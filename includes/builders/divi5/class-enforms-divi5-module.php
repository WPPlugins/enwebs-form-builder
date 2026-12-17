<?php
/**
 * Native Divi 5 module "Enwebs Form Builder" (loaded only by Divi 5's module library).
 */

if (!defined('ABSPATH')) {
    exit;
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

class EnForms_Divi5_Module implements DependencyInterface {

    public function load(): void {
        ModuleRegistration::register_module(__DIR__, array('render_callback' => array(__CLASS__, 'render_callback')));
    }

    public static function render_callback($attrs, $child_modules_content, $block, $elements, $default_printed_style_attrs = array()) {
        $form_id = (int) ($attrs['form']['advanced']['formId']['desktop']['value'] ?? 0);
        $title = ($attrs['form']['advanced']['showTitle']['desktop']['value'] ?? 'off') === 'on';
        $parent = BlockParserStore::get_parent($block->parsed_block['id'], $block->parsed_block['storeInstance']);
        return Module::render(array(
            'orderIndex' => $block->parsed_block['orderIndex'],
            'storeInstance' => $block->parsed_block['storeInstance'],
            'attrs' => $attrs,
            'elements' => $elements,
            'defaultPrintedStyleAttrs' => $default_printed_style_attrs,
            'id' => $block->parsed_block['id'],
            'name' => $block->block_type->name,
            'moduleCategory' => $block->block_type->category,
            'parentAttrs' => $parent->attrs ?? array(),
            'parentId' => $parent->id ?? '',
            'parentName' => $parent->blockName ?? '', // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- WP_Block_Parser_Block property.
            'children' => array(
                $elements->style_components(array('attrName' => 'module')),
                HTMLUtility::render(array(
                    'tag' => 'div',
                    'tagEscaped' => true,
                    'attributes' => array('class' => 'et_pb_module_inner'),
                    'childrenSanitizer' => 'et_core_esc_previously',
                    'children' => wp_kses(EnForms_Render::form($form_id, $title), EnForms_Kses::ui()),
                )),
                $child_modules_content,
            ),
        ));
    }
}
