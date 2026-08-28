<?php

namespace Razecode\ProductLabel\Model\Indexer;

use Magento\Framework\Indexer\ActionInterface;
use Magento\Framework\Mview\ActionInterface as MviewActionInterface;

class ProductLabel implements ActionInterface, MviewActionInterface
{
    /**
     * @var IndexBuilder
     */
    private $indexBuilder;

    public function __construct(IndexBuilder $indexBuilder)
    {
        $this->indexBuilder = $indexBuilder;
    }

    public function executeFull()
    {
        $this->indexBuilder->reindexFull();
    }

    public function executeList(array $ids)
    {
        $this->indexBuilder->reindexByProductIds($ids);
    }

    public function executeRow($id)
    {
        $this->indexBuilder->reindexByProductIds([(int)$id]);
    }

    public function execute($ids)
    {
        $this->indexBuilder->reindexByProductIds($ids);
    }
}
