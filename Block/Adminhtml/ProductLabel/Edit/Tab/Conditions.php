<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Edit\Tab;

use Razecode\ProductLabel\Model\Rule\LabelRuleFactory;

class Conditions extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    /**
     * @var LabelRuleFactory
     */
    private $labelRuleFactory;

    /**
     * @var \Magento\Backend\Block\Widget\Form\Renderer\Fieldset
     */
    private $rendererFieldset;

    /**
     * @var \Magento\Rule\Block\Conditions
     */
    private $conditionsBlock;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        LabelRuleFactory $labelRuleFactory,
        \Magento\Backend\Block\Widget\Form\Renderer\Fieldset $rendererFieldset,
        \Magento\Rule\Block\Conditions $conditionsBlock,
        array $data = []
    ) {
        $this->labelRuleFactory = $labelRuleFactory;
        $this->rendererFieldset = $rendererFieldset;
        $this->conditionsBlock = $conditionsBlock;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $model = $this->_coreRegistry->registry('razecode_productlabel');
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('productlabel_');

        $rule = $this->labelRuleFactory->create();
        if ($model->getId()) {
            $rule->loadFromLabel($model);
        }

        $renderer = $this->rendererFieldset->setTemplate('Magento_CatalogRule::promo/fieldset.phtml')
            ->setNewChildUrl(
                $this->getUrl(
                    'razecode/productlabel/newConditionHtml/form/productlabel_conditions_fieldset',
                    ['form_namespace' => 'productlabel_form']
                )
            )
            ->setFieldSetId('productlabel_conditions_fieldset');

        $fieldset = $form->addFieldset('conditions_fieldset', [
            'legend' => __('Conditions (optional filter on assigned products)'),
        ])->setRenderer($renderer);

        $fieldset->addField('conditions', 'text', [
            'name' => 'conditions',
            'label' => __('Conditions'),
            'title' => __('Conditions'),
            'required' => false,
        ])->setRule($rule)->setRenderer($this->conditionsBlock);

        $form->setValues($model->getData());
        $this->setForm($form);
        return parent::_prepareForm();
    }

    public function getTabLabel()
    {
        return __('Conditions');
    }

    public function getTabTitle()
    {
        return __('Conditions');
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
