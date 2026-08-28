<?php

namespace Razecode\ProductLabel\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class LabelProvider
{
    private const INDEX_TABLE = 'razecode_productlabel_index';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    public function __construct(
        ResourceConnection $resourceConnection,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
    }

    /**
     * @param int $productId
     * @param int|null $storeId
     * @param int|null $customerGroupId
     * @param string|null $positionFilter
     * @return array
     */
    public function getLabelsForProduct(
        int $productId,
        ?int $storeId = null,
        ?int $customerGroupId = null,
        ?string $positionFilter = null
    ): array {
        if (!$this->scopeConfig->isSetFlag('productlabel/general/enable', ScopeInterface::SCOPE_STORE)) {
            return [];
        }

        $storeId = $storeId ?? (int)$this->storeManager->getStore()->getId();
        $customerGroupId = $customerGroupId ?? 0;

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName(self::INDEX_TABLE))
            ->where('product_id = ?', $productId)
            ->where('store_id = ?', $storeId)
            ->where('customer_group_id = ?', $customerGroupId)
            ->order('sortorder ASC');

        if ($positionFilter) {
            $select->where('label_position = ?', $positionFilter);
        }

        $labels = $connection->fetchAll($select);
        $max = (int)$this->scopeConfig->getValue(
            'productlabel/general/max_labels_per_product',
            ScopeInterface::SCOPE_STORE
        ) ?: 5;

        return array_slice($labels, 0, $max);
    }
}
