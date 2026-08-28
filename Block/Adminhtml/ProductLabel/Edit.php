<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel;

class Edit extends \Magento\Backend\Block\Widget\Form\Container
{
    /**
     * Core registry
     *
     * @var \Magento\Framework\Registry
     */
    protected $_coreRegistry = null;

    /**
     * @param \Magento\Backend\Block\Widget\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param array $data
     */
    public function __construct(
        \Magento\Backend\Block\Widget\Context $context,
        \Magento\Framework\Registry $registry,
        array $data = []
    ) {
        $this->_coreRegistry = $registry;
        parent::__construct($context, $data);
    }

    /**
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_objectId = 'productlabel_id';
        $this->_blockGroup = 'Razecode_ProductLabel';
        $this->_controller = 'adminhtml_ProductLabel';

        parent::_construct();

        $this->buttonList->update('save', 'label', __('Save Label'));
        $this->buttonList->add(
            'saveandcontinue',
            [
                'label' => __('Save and Continue Edit'),
                'class' => 'save',
                'data_attribute' => [
                    'mage-init' => [
                        'button' => ['event' => 'saveAndContinueEdit', 'target' => '#edit_form'],
                    ],
                ]
            ],
            -100
        );

        $this->buttonList->update('delete', 'label', __('Delete Label'));

        if ($this->_coreRegistry->registry('razecode_productlabel')
            && $this->_coreRegistry->registry('razecode_productlabel')->getId()) {
            $this->buttonList->add(
                'duplicate',
                [
                    'label' => __('Duplicate'),
                    'onclick' => 'setLocation(\'' . $this->getDuplicateUrl() . '\')',
                    'class' => 'duplicate',
                ],
                -90
            );
        }
    }

    public function getDuplicateUrl()
    {
        return $this->getUrl('*/*/duplicate', [
            'productlabel_id' => $this->_coreRegistry->registry('razecode_productlabel')->getId(),
        ]);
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

    /**
     * Getter of url for "Save and Continue" button
     * tab_id will be replaced by desired by JS later
     *
     * @return string
     */
    protected function _getSaveAndContinueUrl()
    {
        return $this->getUrl('razecode/*/save', ['_current' => true, 'back' => 'edit', 'active_tab' => '']);
    }

}
