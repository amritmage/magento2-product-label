<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel\Edit\Tab;

class Preview extends \Magento\Backend\Block\Template implements \Magento\Backend\Block\Widget\Tab\TabInterface
{
    protected $_template = 'Razecode_ProductLabel::productlabel/edit/tab/preview.phtml';

    /**
     * @var \Magento\Framework\Registry
     */
    private $coreRegistry;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        array $data = []
    ) {
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context, $data);
    }

    public function getPreviewUrl()
    {
        return $this->getUrl('razecode/productlabel/preview');
    }

    public function getLabelId()
    {
        $model = $this->coreRegistry->registry('razecode_productlabel');
        return $model ? (int)$model->getId() : 0;
    }

    public function getTabLabel()
    {
        return __('Preview');
    }

    public function getTabTitle()
    {
        return __('Preview');
    }

    public function canShowTab()
    {
        $model = $this->coreRegistry->registry('razecode_productlabel');
        return $model && $model->getId();
    }

    public function isHidden()
    {
        return false;
    }
}
