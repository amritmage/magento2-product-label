<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Edit\Tab;

use Razecode\ProductLabel\Model\ProductLabel\Source\DesignerShape;
use Razecode\ProductLabel\Model\ProductLabel\Source\LabelType;
use Razecode\ProductLabel\Model\ProductLabel\Source\Position;
use Razecode\ProductLabel\Model\ProductLabel\Source\VariantInheritance;

class Designer extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    /**
     * @var LabelType
     */
    private $labelType;

    /**
     * @var DesignerShape
     */
    private $designerShape;

    /**
     * @var Position
     */
    private $positionSource;

    /**
     * @var VariantInheritance
     */
    private $variantInheritance;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        LabelType $labelType,
        DesignerShape $designerShape,
        Position $positionSource,
        VariantInheritance $variantInheritance,
        array $data = []
    ) {
        $this->labelType = $labelType;
        $this->designerShape = $designerShape;
        $this->positionSource = $positionSource;
        $this->variantInheritance = $variantInheritance;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $model = $this->_coreRegistry->registry('razecode_productlabel');
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('productlabel_');

        $fieldset = $form->addFieldset('designer_fieldset', ['legend' => __('Visual Label Designer')]);

        $fieldset->addField('label_type_designer', 'select', [
            'name' => 'label_type',
            'label' => __('Label Type'),
            'title' => __('Label Type'),
            'values' => $this->labelType->toOptionArray(),
        ]);

        $fieldset->addField('label_text', 'text', [
            'name' => 'label_text',
            'label' => __('Label Text'),
            'title' => __('Label Text'),
        ]);

        $fieldset->addField('designer_shape', 'select', [
            'name' => 'designer_shape',
            'label' => __('Shape'),
            'title' => __('Shape'),
            'values' => $this->designerShape->toOptionArray(),
        ]);

        $fieldset->addField('text_color', 'text', [
            'name' => 'text_color',
            'label' => __('Text Color'),
            'title' => __('Text Color'),
            'class' => 'razecode-color-input',
        ]);

        $fieldset->addField('bg_color', 'text', [
            'name' => 'bg_color',
            'label' => __('Background Color'),
            'title' => __('Background Color'),
            'class' => 'razecode-color-input',
        ]);

        $fieldset->addField('font_size', 'text', [
            'name' => 'font_size',
            'label' => __('Font Size'),
            'title' => __('Font Size'),
            'note' => __('Example: 14px'),
        ]);

        $fieldset->addField('label_position', 'select', [
            'name' => 'label_position',
            'label' => __('Position'),
            'title' => __('Position'),
            'required' => true,
            'values' => $this->positionSource->getAllOptions(),
        ]);

        $fieldset->addField('variant_inheritance', 'select', [
            'name' => 'variant_inheritance',
            'label' => __('Variant Inheritance'),
            'title' => __('Variant Inheritance'),
            'values' => $this->variantInheritance->toOptionArray(),
            'note' => __('Control how labels propagate between configurable/bundle/grouped parents and variants.'),
        ]);

        $fieldset->addField('designer_config', 'hidden', [
            'name' => 'designer_config',
        ]);

        $fieldset->addField('designer_preview_note', 'note', [
            'text' => $this->getLayout()
                ->createBlock(\Magento\Framework\View\Element\Template::class)
                ->setTemplate('Razecode_ProductLabel::productlabel/edit/tab/designer_canvas.phtml')
                ->toHtml(),
        ]);

        $form->setValues($model->getData());
        $this->setForm($form);
        return parent::_prepareForm();
    }

    public function getTabLabel()
    {
        return __('Visual Designer');
    }

    public function getTabTitle()
    {
        return __('Visual Designer');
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
