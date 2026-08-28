<?php

namespace Razecode\ProductLabel\Model\SmartTemplate;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Reports\Model\ResourceModel\Report\Bestsellers\CollectionFactory as BestsellerCollectionFactory;
use Magento\Store\Model\ScopeInterface;
use Razecode\ProductLabel\Model\ProductLabel\Source\SmartTemplate as SmartTemplateSource;

class Evaluator
{
    /**
     * @var CollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var BestsellerCollectionFactory
     */
    private $bestsellerCollectionFactory;

    public function __construct(
        CollectionFactory $productCollectionFactory,
        ResourceConnection $resourceConnection,
        ScopeConfigInterface $scopeConfig,
        BestsellerCollectionFactory $bestsellerCollectionFactory
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->resourceConnection = $resourceConnection;
        $this->scopeConfig = $scopeConfig;
        $this->bestsellerCollectionFactory = $bestsellerCollectionFactory;
    }

    /**
     * @param \Razecode\ProductLabel\Model\ProductLabel $label
     * @return int[]
     */
    public function getMatchingProductIds($label): array
    {
        $template = (string)$label->getData('smart_template');
        if ($template === '') {
            return [];
        }

        switch ($template) {
            case SmartTemplateSource::SALE:
                return $this->getSaleProductIds();
            case SmartTemplateSource::NEW_PRODUCT:
                return $this->getNewProductIds((int)$label->getData('less_days') ?: 30);
            case SmartTemplateSource::LOW_STOCK:
                return $this->getLowStockProductIds(
                    (int)($label->getData('stock_threshold') ?: $this->getDefaultLowStockThreshold())
                );
            case SmartTemplateSource::BESTSELLER:
                return $this->getBestsellerProductIds();
            default:
                return [];
        }
    }

    /**
     * @param Product $product
     * @param string $template
     * @param array $labelData
     * @return bool
     */
    public function productMatchesTemplate(Product $product, string $template, array $labelData = []): bool
    {
        switch ($template) {
            case SmartTemplateSource::SALE:
                return $this->isOnSale($product);
            case SmartTemplateSource::NEW_PRODUCT:
                $days = (int)($labelData['less_days'] ?? 30);
                return $this->isNewProduct($product, $days);
            case SmartTemplateSource::LOW_STOCK:
                $threshold = (int)($labelData['stock_threshold'] ?? $this->getDefaultLowStockThreshold());
                return $this->isLowStock($product, $threshold);
            case SmartTemplateSource::BESTSELLER:
                return in_array((int)$product->getId(), $this->getBestsellerProductIds(), true);
            default:
                return false;
        }
    }

    private function getSaleProductIds(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $priceTable = $this->resourceConnection->getTableName('catalog_product_index_price');
        $select = $connection->select()
            ->from($priceTable, ['entity_id'])
            ->where('final_price < price');

        return array_map('intval', $connection->fetchCol($select));
    }

    private function isOnSale(Product $product): bool
    {
        $special = (float)$product->getSpecialPrice();
        $price = (float)$product->getPrice();
        return $special > 0 && $special < $price;
    }

    private function getNewProductIds(int $days): array
    {
        if ($days <= 0) {
            $days = 30;
        }
        $from = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect('entity_id');
        $collection->addAttributeToFilter('created_at', ['gteq' => $from]);
        return array_map('intval', $collection->getAllIds());
    }

    private function isNewProduct(Product $product, int $days): bool
    {
        if ($days <= 0) {
            $days = 30;
        }
        $created = strtotime((string)$product->getCreatedAt());
        return $created >= strtotime('-' . $days . ' days');
    }

    private function getLowStockProductIds(int $threshold): array
    {
        $connection = $this->resourceConnection->getConnection();
        $stockTable = $this->resourceConnection->getTableName('cataloginventory_stock_item');
        $select = $connection->select()
            ->from($stockTable, ['product_id'])
            ->where('qty <= ?', $threshold)
            ->where('is_in_stock = ?', 1);

        return array_map('intval', $connection->fetchCol($select));
    }

    private function isLowStock(Product $product, int $threshold): bool
    {
        $extension = $product->getExtensionAttributes();
        if ($extension && $extension->getStockItem()) {
            $qty = (float)$extension->getStockItem()->getQty();
            return $qty <= $threshold && $extension->getStockItem()->getIsInStock();
        }
        return false;
    }

    private function getBestsellerProductIds(): array
    {
        $days = (int)$this->scopeConfig->getValue(
            'productlabel/general/bestseller_days',
            ScopeInterface::SCOPE_STORE
        ) ?: 30;
        $limit = (int)$this->scopeConfig->getValue(
            'productlabel/general/bestseller_limit',
            ScopeInterface::SCOPE_STORE
        ) ?: 100;

        $collection = $this->bestsellerCollectionFactory->create();
        $collection->setPeriod('day');
        $collection->addStoreFilter();
        $collection->setPageSize($limit);

        return array_map('intval', $collection->getColumnValues('product_id'));
    }

    private function getDefaultLowStockThreshold(): int
    {
        return (int)$this->scopeConfig->getValue(
            'productlabel/general/low_stock_threshold',
            ScopeInterface::SCOPE_STORE
        ) ?: 5;
    }
}
