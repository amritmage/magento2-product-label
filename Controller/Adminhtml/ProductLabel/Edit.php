<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use Razecode\ProductLabel\Model\ProductLabelFactory;

class Edit extends AbstractProductLabel
{
    /**
     * @var Registry
     */
    private $coreRegistry;

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @var ProductLabelFactory
     */
    private $productLabelFactory;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        Registry $registry,
        ProductLabelFactory $productLabelFactory
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->coreRegistry = $registry;
        $this->productLabelFactory = $productLabelFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $id = (int)$this->getRequest()->getParam('productlabel_id');
        $model = $this->productLabelFactory->create();

        if ($id) {
            $model->load($id);
            if (!$model->getId()) {
                $this->messageManager->addErrorMessage(__('This Label no longer exists.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
        }

        $data = $this->_getSession()->getFormData(true);
        if (!empty($data)) {
            $model->setData($data);
        }

        $this->coreRegistry->register('razecode_productlabel', $model);

        $resultPage = $this->resultPageFactory->create();
        $resultPage->addBreadcrumb(
            $id ? __('Edit Product Label') : __('New Label'),
            $id ? __('Edit Product Label') : __('New Label')
        );
        $resultPage->getConfig()->getTitle()->prepend(__('Label'));
        $resultPage->getConfig()->getTitle()->prepend(
            $model->getId() ? __('Edit Label - %1', $model->getData('productlabel_name')) : __('New Label')
        );

        return $resultPage;
    }
}
