<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Edit\Tab;

use Razecode\ProductLabel\Model\ProductLabel\Source\LabelType;
use Razecode\ProductLabel\Model\ProductLabel\Source\SmartTemplate;

class Display extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    /**
     * @var LabelType
     */
    private $labelType;

    /**
     * @var SmartTemplate
     */
    private $smartTemplate;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        LabelType $labelType,
        SmartTemplate $smartTemplate,
        array $data = []
    ) {
        $this->labelType = $labelType;
        $this->smartTemplate = $smartTemplate;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $model = $this->_coreRegistry->registry('razecode_productlabel');
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('productlabel_');
        $fieldset = $form->addFieldset('display_fieldset', ['legend' => __('Display & Smart Rules')]);

        $fieldset->addField('label_type', 'select', [
            'name' => 'label_type',
            'label' => __('Label Type'),
            'title' => __('Label Type'),
            'values' => $this->labelType->toOptionArray(),
            'required' => true,
        ]);

        $fieldset->addField('label_text', 'text', [
            'name' => 'label_text',
            'label' => __('Label Text'),
            'title' => __('Label Text'),
            'note' => __('Used for text and CSS badge labels. Supports placeholders like {discount_percent}.'),
        ]);

        $fieldset->addField('css_class', 'text', [
            'name' => 'css_class',
            'label' => __('CSS Class'),
            'title' => __('CSS Class'),
        ]);

        $fieldset->addField('text_color', 'text', [
            'name' => 'text_color',
            'label' => __('Text Color'),
            'title' => __('Text Color'),
            'note' => __('Example: #ffffff'),
        ]);

        $fieldset->addField('bg_color', 'text', [
            'name' => 'bg_color',
            'label' => __('Background Color'),
            'title' => __('Background Color'),
            'note' => __('Example: #e74c3c'),
        ]);

        $fieldset->addField('font_size', 'text', [
            'name' => 'font_size',
            'label' => __('Font Size'),
            'title' => __('Font Size'),
            'note' => __('Example: 14px'),
        ]);

        $fieldset->addField('alt_text', 'text', [
            'name' => 'alt_text',
            'label' => __('Alt Text'),
            'title' => __('Alt Text'),
        ]);

        $fieldset->addField('link_url', 'text', [
            'name' => 'link_url',
            'label' => __('Link URL'),
            'title' => __('Link URL'),
        ]);

        $fieldset->addField('link_target', 'select', [
            'name' => 'link_target',
            'label' => __('Link Target'),
            'title' => __('Link Target'),
            'values' => [
                ['value' => '_self', 'label' => __('Same Window')],
                ['value' => '_blank', 'label' => __('New Window')],
            ],
        ]);

        $fieldset->addField('smart_template', 'select', [
            'name' => 'smart_template',
            'label' => __('Smart Template'),
            'title' => __('Smart Template'),
            'values' => $this->smartTemplate->toOptionArray(),
            'note' => __('Automatically assign label to products matching template rules.'),
        ]);

        $fieldset->addField('stock_threshold', 'text', [
            'name' => 'stock_threshold',
            'label' => __('Low Stock Threshold'),
            'title' => __('Low Stock Threshold'),
            'class' => 'validate-number',
            'note' => __('Used when Smart Template is Low Stock.'),
        ]);

        $form->setValues($model->getData());
        $this->setForm($form);
        return parent::_prepareForm();
    }

    public function getTabLabel()
    {
        return __('Display & Smart Rules');
    }

    public function getTabTitle()
    {
        return __('Display & Smart Rules');
    }

    public function canShowTab()
    {
        return true;
    }

    public function isHidden()
    {
        return false;
    }
}
