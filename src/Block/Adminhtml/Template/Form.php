<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Block\Adminhtml\Template;

/**
 * Form of a template.
 */
class Form extends \Infrangible\BackendWidget\Block\Form
{
    /**
     * Adds the fields.
     *
     * @param \Magento\Framework\Data\Form $form
     *
     * @return void
     */
    protected function prepareFields(\Magento\Framework\Data\Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')]);

        $this->addTextField($fieldSet, 'name', __('Name')->render(), true);
        $this->addEavAttributeProductField($fieldSet, 'attribute_id', __('Attribute')->render(), true);
        $this->addTextareaField($fieldSet, 'template', __('Template')->render(), true);
        $this->addEavAttributeSetField($fieldSet, 'attribute_set_id', __('Attribute Set')->render());
        $this->addTypeIdField($fieldSet, 'type_id', __('Product Type')->render());
        $this->addYesNoField($fieldSet, 'only_empty', __('Only Products Without Value')->render(), true);
        $this->addTextField($fieldSet, 'position', __('Position')->render(), true);
        $this->addYesNoField($fieldSet, 'active', __('Active')->render(), true);

        $form->getElement('attribute_id')?->setData('note', __('The attribute to fill, a text field or text area.'));
        $form->getElement('template')?->setData(
            'note',
            __('{{code}} is the value of the attribute with this code, {{categories}} the categories of the product.')
            . ' ' . __('Text in square brackets is left out if one of its attributes has no value.')
        );
        $form->getElement('attribute_set_id')?->setData('note', __('Empty: all attribute sets.'));
        $form->getElement('type_id')?->setData('note', __('Empty: all product types.'));
        $form->getElement('only_empty')?->setData(
            'note',
            __('No: existing values are replaced, also those that were entered by hand.')
        );
        $form->getElement('position')?->setData('note', __('The templates are processed in this order.'));
    }
}
