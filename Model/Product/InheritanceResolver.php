<?php

namespace Razecode\ProductLabel\Model\Product;

use Magento\Catalog\Model\Product\Type;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\ScopeInterface;
use Razecode\ProductLabel\Model\ProductLabel\Source\VariantInheritance;

class InheritanceResolver
{
    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    public function __construct(ResourceConnection $resourceConnection, ScopeConfigInterface $scopeConfig)
    {
        $this->resourceConnection = $resourceConnection;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @param int[] $productIds
     * @param string|null $labelInheritance use_config|none|parent_to_child|child_to_parent|both
     * @return int[]
     */
    public function expandProductIds(array $productIds, ?string $labelInheritance = null): array
    {
        if (!$this->scopeConfig->isSetFlag('productlabel/general/inheritance_enabled', ScopeInterface::SCOPE_STORE)) {
            return $productIds;
        }

        $mode = $this->resolveMode($labelInheritance);
        if ($mode === VariantInheritance::NONE) {
            return $productIds;
        }

        $expanded = $productIds;
        foreach ($productIds as $productId) {
            $expanded = array_merge($expanded, $this->getRelatedIds((int)$productId, $mode));
        }

        return array_values(array_unique(array_filter(array_map('intval', $expanded))));
    }

    private function resolveMode(?string $labelInheritance): string
    {
        if ($labelInheritance && $labelInheritance !== VariantInheritance::USE_CONFIG) {
            return $labelInheritance;
        }

        return (string)$this->scopeConfig->getValue(
            'productlabel/general/inheritance_mode',
            ScopeInterface::SCOPE_STORE
        ) ?: VariantInheritance::PARENT_TO_CHILD;
    }

    /**
     * @return int[]
     */
    private function getRelatedIds(int $productId, string $mode): array
    {
        $related = [];

        if (in_array($mode, [VariantInheritance::PARENT_TO_CHILD, VariantInheritance::BOTH], true)) {
            $related = array_merge($related, $this->getChildIds($productId));
        }

        if (in_array($mode, [VariantInheritance::CHILD_TO_PARENT, VariantInheritance::BOTH], true)) {
            $related = array_merge($related, $this->getParentIds($productId));
            $related = array_merge($related, $this->getSiblingIds($productId));
        }

        return $related;
    }

    /**
     * @return int[]
     */
    private function getChildIds(int $productId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $ids = [];

        $superLinkTable = $this->resourceConnection->getTableName('catalog_product_super_link');
        $select = $connection->select()
            ->from($superLinkTable, ['product_id'])
            ->where('parent_id = ?', $productId);
        $ids = array_merge($ids, array_map('intval', $connection->fetchCol($select)));

        $bundleSelectionTable = $this->resourceConnection->getTableName('catalog_product_bundle_selection');
        if ($connection->isTableExists($bundleSelectionTable)) {
            $select = $connection->select()
                ->from($bundleSelectionTable, ['product_id'])
                ->where('parent_product_id = ?', $productId);
            $ids = array_merge($ids, array_map('intval', $connection->fetchCol($select)));
        }

        $groupedLinkTable = $this->resourceConnection->getTableName('catalog_product_link');
        $select = $connection->select()
            ->from($groupedLinkTable, ['linked_product_id'])
            ->where('product_id = ?', $productId)
            ->where('link_type_id = ?', \Magento\Catalog\Model\Product\Link::LINK_TYPE_GROUPED);
        $ids = array_merge($ids, array_map('intval', $connection->fetchCol($select)));

        return $ids;
    }

    /**
     * @return int[]
     */
    private function getParentIds(int $productId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $ids = [];

        $superLinkTable = $this->resourceConnection->getTableName('catalog_product_super_link');
        $select = $connection->select()
            ->from($superLinkTable, ['parent_id'])
            ->where('product_id = ?', $productId);
        $ids = array_merge($ids, array_map('intval', $connection->fetchCol($select)));

        $bundleSelectionTable = $this->resourceConnection->getTableName('catalog_product_bundle_selection');
        if ($connection->isTableExists($bundleSelectionTable)) {
            $select = $connection->select()
                ->from($bundleSelectionTable, ['parent_product_id'])
                ->where('product_id = ?', $productId);
            $ids = array_merge($ids, array_map('intval', $connection->fetchCol($select)));
        }

        $groupedLinkTable = $this->resourceConnection->getTableName('catalog_product_link');
        $select = $connection->select()
            ->from($groupedLinkTable, ['product_id'])
            ->where('linked_product_id = ?', $productId)
            ->where('link_type_id = ?', \Magento\Catalog\Model\Product\Link::LINK_TYPE_GROUPED);
        $ids = array_merge($ids, array_map('intval', $connection->fetchCol($select)));

        return $ids;
    }

    /**
     * @return int[]
     */
    private function getSiblingIds(int $productId): array
    {
        $parentIds = $this->getParentIds($productId);
        $siblings = [];
        foreach ($parentIds as $parentId) {
            $siblings = array_merge($siblings, $this->getChildIds($parentId));
        }

        return array_diff($siblings, [$productId]);
    }
}
