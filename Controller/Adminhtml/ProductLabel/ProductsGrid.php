<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\LayoutFactory;

class ProductsGrid extends AbstractProductLabel
{
    /**
     * @var LayoutFactory
     */
    private $resultLayoutFactory;

    public function __construct(Context $context, LayoutFactory $resultLayoutFactory)
    {
        $this->resultLayoutFactory = $resultLayoutFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $resultLayout = $this->resultLayoutFactory->create();
        $resultLayout->getLayout()->getBlock('productlabel.edit.tab.products')
            ->setInProducts($this->getRequest()->getPost('productlabel_products', null));

        return $resultLayout;
    }
}
