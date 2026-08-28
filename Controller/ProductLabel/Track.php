<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\ScopeInterface;
use Razecode\ProductLabel\Model\Analytics\Tracker;

class Track extends Action
{
    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var Tracker
     */
    private $tracker;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        Tracker $tracker,
        ScopeConfigInterface $scopeConfig
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->tracker = $tracker;
        $this->scopeConfig = $scopeConfig;
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();

        if (!$this->scopeConfig->isSetFlag('productlabel/general/enable_analytics', ScopeInterface::SCOPE_STORE)) {
            return $result->setData(['success' => false]);
        }

        $labelId = (int)$this->getRequest()->getParam('label_id');
        $productId = (int)$this->getRequest()->getParam('product_id');
        $eventType = (string)$this->getRequest()->getParam('event_type', Tracker::EVENT_CLICK);
        $storeId = (int)$this->getRequest()->getParam('store_id', 0);

        if ($labelId && $productId) {
            $this->tracker->track($labelId, $productId, $storeId, $eventType);
        }

        return $result->setData(['success' => true]);
    }
}
