<?php

namespace Razecode\ProductLabel\Cron;

use Razecode\ProductLabel\Model\Indexer\IndexBuilder;

class ReindexLabels
{
    /**
     * @var IndexBuilder
     */
    private $indexBuilder;

    public function __construct(IndexBuilder $indexBuilder)
    {
        $this->indexBuilder = $indexBuilder;
    }

    public function execute()
    {
        $this->indexBuilder->reindexFull();
    }
}
