<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Edit\Tab;

class Scope extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    /**
     * @var \Magento\Store\Model\System\Store
     */
    private $systemStore;

    /**
     * @var \Magento\Customer\Model\ResourceModel\Group\CollectionFactory
     */
    private $groupCollectionFactory;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        \Magento\Store\Model\System\Store $systemStore,
        \Magento\Customer\Model\ResourceModel\Group\CollectionFactory $groupCollectionFactory,
        array $data = []
    ) {
        $this->systemStore = $systemStore;
        $this->groupCollectionFactory = $groupCollectionFactory;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    protected function _prepareForm()
    {
        $model = $this->_coreRegistry->registry('razecode_productlabel');
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('productlabel_');
        $fieldset = $form->addFieldset('scope_fieldset', ['legend' => __('Scope & Schedule')]);

        $fieldset->addField('date_from', 'date', [
            'name' => 'date_from',
            'label' => __('Active From'),
            'title' => __('Active From'),
            'date_format' => 'yyyy-MM-dd',
            'time_format' => 'HH:mm:ss',
            'required' => false,
        ]);

        $fieldset->addField('date_to', 'date', [
            'name' => 'date_to',
            'label' => __('Active To'),
            'title' => __('Active To'),
            'date_format' => 'yyyy-MM-dd',
            'time_format' => 'HH:mm:ss',
            'required' => false,
        ]);

        $fieldset->addField('store_ids', 'multiselect', [
            'name' => 'store_ids[]',
            'label' => __('Store Views'),
            'title' => __('Store Views'),
            'values' => $this->systemStore->getStoreValuesForForm(false, true),
            'note' => __('Leave empty to apply to all store views.'),
        ]);

        $groups = [];
        foreach ($this->groupCollectionFactory->create() as $group) {
            $groups[] = ['value' => $group->getId(), 'label' => $group->getCustomerGroupCode()];
        }

        $fieldset->addField('customer_group_ids', 'multiselect', [
            'name' => 'customer_group_ids[]',
            'label' => __('Customer Groups'),
            'title' => __('Customer Groups'),
            'values' => $groups,
            'note' => __('Leave empty to apply to all customer groups.'),
        ]);

        if ($model->getData('store_ids') && !is_array($model->getData('store_ids'))) {
            $model->setData('store_ids', explode(',', (string)$model->getData('store_ids')));
        }
        if ($model->getData('customer_group_ids') && !is_array($model->getData('customer_group_ids'))) {
            $model->setData('customer_group_ids', explode(',', (string)$model->getData('customer_group_ids')));
        }

        $form->setValues($model->getData());
        $this->setForm($form);
        return parent::_prepareForm();
    }

    public function getTabLabel()
    {
        return __('Scope & Schedule');
    }

    public function getTabTitle()
    {
        return __('Scope & Schedule');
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
