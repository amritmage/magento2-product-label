<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Razecode\ProductLabel\Model\ProductLabelFactory;

class Duplicate extends AbstractProductLabel
{
    public const ADMIN_RESOURCE = 'Razecode_ProductLabel::save';

    /**
     * @var ProductLabelFactory
     */
    private $productLabelFactory;

    public function __construct(Context $context, ProductLabelFactory $productLabelFactory)
    {
        parent::__construct($context);
        $this->productLabelFactory = $productLabelFactory;
    }

    public function execute()
    {
        $id = (int)$this->getRequest()->getParam('productlabel_id');
        $resultRedirect = $this->resultRedirectFactory->create();

        if (!$id) {
            $this->messageManager->addErrorMessage(__('Label not found.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            $original = $this->productLabelFactory->create()->load($id);
            if (!$original->getId()) {
                throw new \RuntimeException(__('Label not found.'));
            }

            $duplicate = $this->productLabelFactory->create();
            $duplicate->setData($original->getData());
            $duplicate->unsetData('productlabel_id');
            $duplicate->setData('productlabel_name', $original->getData('productlabel_name') . ' (Copy)');
            $duplicate->save();

            $this->messageManager->addSuccessMessage(__('Label duplicated successfully.'));
            return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $duplicate->getId()]);
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $id]);
        }
    }
}
