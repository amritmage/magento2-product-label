<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Razecode\ProductLabel\Model\ProductLabelFactory;

class Delete extends AbstractProductLabel
{
    public const ADMIN_RESOURCE = 'Razecode_ProductLabel::delete';

    /**
     * @var ProductLabelFactory
     */
    private $productLabelFactory;

    public function __construct(Context $context, ProductLabelFactory $productLabelFactory)
    {
        $this->productLabelFactory = $productLabelFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $id = (int)$this->getRequest()->getParam('productlabel_id');
        $resultRedirect = $this->resultRedirectFactory->create();

        if (!$id) {
            $this->messageManager->addErrorMessage(__('We can\'t find a Label to delete.'));
            return $resultRedirect->setPath('*/*/');
        }

        try {
            $model = $this->productLabelFactory->create();
            $model->load($id);
            if ($model->getId()) {
                $model->delete();
            }
            $this->messageManager->addSuccessMessage(__('The Label has been deleted.'));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $id]);
        }

        return $resultRedirect->setPath('*/*/');
    }
}
