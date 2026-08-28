<?php

namespace Razecode\ProductLabel\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Razecode\ProductLabel\Model\Indexer\IndexBuilder;

class ReindexLabelAfterSave implements ObserverInterface
{
    /**
     * @var IndexBuilder
     */
    private $indexBuilder;

    public function __construct(IndexBuilder $indexBuilder)
    {
        $this->indexBuilder = $indexBuilder;
    }

    public function execute(Observer $observer)
    {
        $label = $observer->getEvent()->getObject();
        if (!$label || !$label->getId()) {
            return;
        }

        $this->indexBuilder->reindexByLabelId((int)$label->getId());
    }
}
