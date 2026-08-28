<?php

namespace Razecode\ProductLabel\Cron;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Razecode\ProductLabel\Model\Indexer\IndexBuilder;
use Razecode\ProductLabel\Model\ProductLabel;
use Razecode\ProductLabel\Model\ResourceModel\ProductLabel\CollectionFactory;

class LessDaysRule
{
    private $collectionFactory;
    private $productLabel;
    private $resourceConnection;
    private $productCollectionFactory;
    private $indexBuilder;

    public function __construct(
        CollectionFactory $collectionFactory,
        ProductLabel $productLabel,
        ResourceConnection $resourceConnection,
        ProductCollectionFactory $productCollectionFactory,
        IndexBuilder $indexBuilder
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->productLabel = $productLabel;
        $this->resourceConnection = $resourceConnection;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->indexBuilder = $indexBuilder;
    }

    public function execute()
    {
        $labelCollection = $this->collectionFactory->create();
        $labelCollection->addFieldToFilter('less_days', ['gt' => 0]);
        $labelCollection->addFieldToFilter('is_active', ['eq' => 1]);

        foreach ($labelCollection as $label) {
            $lessDays = (int)$label->getData('less_days');
            $from = date('Y-m-d H:i:s', strtotime('-' . $lessDays . ' days'));

            $productCollection = $this->productCollectionFactory->create();
            $productCollection->addAttributeToSelect(['entity_id', 'created_at']);
            $productCollection->addAttributeToFilter('created_at', ['lt' => $from]);

            $productIds = [];
            foreach ($productCollection as $product) {
                $productIds[] = (int)$product->getId();
            }

            $this->saveLessDaysProducts($productIds, (int)$label->getId());
            $this->indexBuilder->reindexByLabelId((int)$label->getId());
        }
    }

    private function saveLessDaysProducts(array $productIds, int $labelId): void
    {
        $oldProducts = (array)$this->productLabel->getLessDaysProductscron($labelId);
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName('razecode_productlabel_product_rel_less_days');
        $insert = array_diff($productIds, $oldProducts);
        $delete = array_diff($oldProducts, $productIds);

        if ($delete) {
            $connection->delete(
                $table,
                ['productlabel_id = ?' => $labelId, 'product_id IN (?)' => $delete]
            );
        }

        if ($insert) {
            $rows = [];
            foreach ($insert as $productId) {
                $rows[] = ['productlabel_id' => $labelId, 'product_id' => (int)$productId];
            }
            $connection->insertMultiple($table, $rows);
        }
    }
}
