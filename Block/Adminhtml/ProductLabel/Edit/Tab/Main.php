<?php
namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Edit\Tab;

class Main extends \Magento\Backend\Block\Widget\Form\Generic implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    /**
     * @var \Magento\Store\Model\System\Store
     */
    protected $store;

    /**
    * @var \Razecode\ProductLabel\Helper\Data $helper
    */
    protected $helper;

    /**
     * @param \Magento\Backend\Block\Template\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Data\FormFactory $formFactory
     * @param array $data
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        \Razecode\ProductLabel\Helper\Data $helper,
        array $data = []
    ) {
        $this->helper = $helper;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * Prepare form
     *
     * @return $this
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    protected function _prepareForm()
    {
        /* @var $model \Razecode\ProductLabel\Model\ProductLabel */
        $model = $this->_coreRegistry->registry('razecode_productlabel');

        /** @var \Magento\Framework\Data\Form $form */
        $form = $this->_formFactory->create();

        $form->setHtmlIdPrefix('productlabel_');

        $fieldset = $form->addFieldset('base_fieldset', ['legend' => __('Label Information')]);

        if ($model->getId()) {
            $fieldset->addField('productlabel_id', 'hidden', ['name' => 'productlabel_id']);
        }

        $objectManager          = \Magento\Framework\App\ObjectManager::getInstance();
        $categorySourceModel    = $objectManager->get('Razecode\ProductLabel\Model\ProductLabel\Source\Category');
        $categoryValue          = $categorySourceModel->toOptionArray();
        
        $fieldset->addField(
            'is_active',
            'select',
            [
                'name' => 'is_active',
                'label' => __('Active'),
                'title' => __('Active'),
                'value' => 1,
                'options' => ['1' => __('Yes'), '0' => __('No')],
            ]
        );

        $fieldset->addField(
            'productlabel_name',
            'text',
            [
                'name' => 'productlabel_name',
                'label' => __('Label Name'),
                'title' => __('Label Name'),
                'required' => true,
            ]
        );

        $fieldset->addField(
            'files',
            'file',
            [
                'name' => 'label_image',
                'label' => __('Label Image'),
                'title' => __('Label Image'),
                'required' => false,
                'note' => 'File size must be less than 2 Mb.',
            ]
        );

        $fieldset->addType(
            'uploadedfile',
            \Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Renderer\FileIconAdmin::class
        );

        $fieldset->addField(
            'label_image',
            'uploadedfile',
            [
                'name'  => 'uploadedfile',
                'label' => __('Uploaded File'),
                'title' => __('Uploaded File'),
                'required' => true,
               
            ]
        );

        $fieldset->addField(
            'label_position',
            'select',
            [
                'name' => 'label_position',
                'label' => __('Label position'),
                'title' => __('Label position'),
                'value' => 1,
                'options' => ['' => __('---Select Position---'),
                 'topleft' => __('Top Left'),
                 'topright' => __('Top Right'),
                 'bottomleft' => __('Bottom Left'),
                 'bottomright' => __('Bottom Right'),
                 'afterprice' => __('After Price')],
                 'required' => true,
            ]
        );        

        $fieldset->addField(
            'less_days',
            'text',
            [
                'name' => 'less_days',
                'label' => __('Less than days'),
                'title' => __('Less than days'),
                'required' => false,
                'class' => 'validate-number',
            ]
        );
        
        $fieldset->addField(
            'category_group',
            'multiselect',
            [
                'name' => 'category_group[]',
                'label' => __('Assign Category'),
                'title' => __('Assign Category'),
                'required' => false,
                'values' => $categoryValue
            ]
        );

        $fieldset->addField(
            'sortorder',
            'text',
            [
                'name' => 'sortorder',
                'label' => __('Priority'),
                'title' => __('Priority'),
                'required' => true,
                'class' => 'validate-number',
            ]
        );

        $form->setValues($model->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * Prepare label for tab
     *
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('Label Display Setting');
    }

    /**
     * Prepare title for tab
     *
     * @return \Magento\Framework\Phrase
     */
    public function getTabTitle()
    {
        return __('Label Display Setting');
    }

    /**
     * {@inheritdoc}
     */
    public function canShowTab()
    {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function isHidden()
    {
        return false;
    }

    /**
     * Check permission for passed action
     *
     * @param string $resourceId
     * @return bool
     */
    protected function _isAllowedAction($resourceId)
    {
        return $this->_authorization->isAllowed($resourceId);
    }
}
