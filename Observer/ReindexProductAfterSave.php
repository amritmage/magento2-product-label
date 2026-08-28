<?php

namespace Razecode\ProductLabel\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Indexer\IndexerRegistry;

class ReindexProductAfterSave implements ObserverInterface
{
    /**
     * @var IndexerRegistry
     */
    private $indexerRegistry;

    public function __construct(IndexerRegistry $indexerRegistry)
    {
        $this->indexerRegistry = $indexerRegistry;
    }

    public function execute(Observer $observer)
    {
        $product = $observer->getEvent()->getProduct();
        if (!$product || !$product->getId()) {
            return;
        }

        $indexer = $this->indexerRegistry->get('razecode_productlabel');
        if (!$indexer->isScheduled()) {
            $indexer->reindexRow((int)$product->getId());
        }
    }
}
