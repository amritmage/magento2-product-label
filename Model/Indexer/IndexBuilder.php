<?php

namespace Razecode\ProductLabel\Model\Indexer;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Razecode\ProductLabel\Model\CatalogRule\LabelRepository;
use Razecode\ProductLabel\Model\Product\InheritanceResolver;
use Razecode\ProductLabel\Model\ProductLabel;
use Razecode\ProductLabel\Model\ResourceModel\ProductLabel\CollectionFactory as LabelCollectionFactory;
use Razecode\ProductLabel\Model\Rule\LabelRuleFactory;
use Razecode\ProductLabel\Model\SmartTemplate\Evaluator as SmartTemplateEvaluator;

class IndexBuilder
{
    private const INDEX_TABLE = 'razecode_productlabel_index';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var LabelCollectionFactory
     */
    private $labelCollectionFactory;

    /**
     * @var ProductCollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var GroupManagementInterface
     */
    private $groupManagement;

    /**
     * @var SmartTemplateEvaluator
     */
    private $smartTemplateEvaluator;

    /**
     * @var LabelRuleFactory
     */
    private $labelRuleFactory;

    /**
     * @var ProductFactory
     */
    private $productFactory;

    /**
     * @var LabelRepository
     */
    private $catalogRuleLabelRepository;

    /**
     * @var InheritanceResolver
     */
    private $inheritanceResolver;

    public function __construct(
        ResourceConnection $resourceConnection,
        LabelCollectionFactory $labelCollectionFactory,
        ProductCollectionFactory $productCollectionFactory,
        StoreManagerInterface $storeManager,
        GroupManagementInterface $groupManagement,
        SmartTemplateEvaluator $smartTemplateEvaluator,
        LabelRuleFactory $labelRuleFactory,
        ProductFactory $productFactory,
        LabelRepository $catalogRuleLabelRepository,
        InheritanceResolver $inheritanceResolver
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->labelCollectionFactory = $labelCollectionFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->storeManager = $storeManager;
        $this->groupManagement = $groupManagement;
        $this->smartTemplateEvaluator = $smartTemplateEvaluator;
        $this->labelRuleFactory = $labelRuleFactory;
        $this->productFactory = $productFactory;
        $this->catalogRuleLabelRepository = $catalogRuleLabelRepository;
        $this->inheritanceResolver = $inheritanceResolver;
    }

    public function reindexFull(): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->truncateTable($this->resourceConnection->getTableName(self::INDEX_TABLE));

        $labels = $this->labelCollectionFactory->create();
        $labels->addFieldToFilter('is_active', 1);

        foreach ($labels as $label) {
            $this->reindexByLabel($label);
        }
    }

    public function reindexByLabelId(int $labelId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete(
            $this->resourceConnection->getTableName(self::INDEX_TABLE),
            ['productlabel_id = ?' => $labelId]
        );

        $label = $this->labelCollectionFactory->create()
            ->addFieldToFilter('productlabel_id', $labelId)
            ->getFirstItem();

        if ($label->getId() && (int)$label->getData('is_active') === 1) {
            $this->reindexByLabel($label);
        }
    }

    /**
     * @param int[] $productIds
     */
    public function reindexByProductIds(array $productIds): void
    {
        $productIds = array_filter(array_map('intval', $productIds));
        if (!$productIds) {
            return;
        }

        $affectedIds = $this->inheritanceResolver->expandProductIds(
            $productIds,
            \Razecode\ProductLabel\Model\ProductLabel\Source\VariantInheritance::BOTH
        );

        $connection = $this->resourceConnection->getConnection();
        $connection->delete(
            $this->resourceConnection->getTableName(self::INDEX_TABLE),
            ['product_id IN (?)' => $affectedIds]
        );

        $labels = $this->labelCollectionFactory->create();
        $labels->addFieldToFilter('is_active', 1);

        foreach ($labels as $label) {
            $labelProductIds = array_intersect($this->getProductIdsForLabel($label), $affectedIds);
            if ($labelProductIds) {
                $this->insertIndexRows($label, $labelProductIds);
            }
        }
    }

    private function reindexByLabel(ProductLabel $label): void
    {
        if (!$this->isLabelScheduledActive($label)) {
            return;
        }

        $productIds = $this->getProductIdsForLabel($label);
        $this->insertIndexRows($label, $productIds);
    }

    /**
     * @return int[]
     */
    private function getProductIdsForLabel(ProductLabel $label): array
    {
        $productIds = [];
        $labelId = (int)$label->getId();
        $connection = $this->resourceConnection->getConnection();

        $manualTable = $this->resourceConnection->getTableName(
            \Razecode\ProductLabel\Model\ResourceModel\ProductLabel::TBL_ATT_PRODUCT
        );
        $productIds = array_merge(
            $productIds,
            array_map('intval', $connection->fetchCol(
                $connection->select()->from($manualTable, ['product_id'])
                    ->where('productlabel_id = ?', $labelId)
            ))
        );

        $lessDaysTable = $this->resourceConnection->getTableName('razecode_productlabel_product_rel_less_days');
        $productIds = array_merge(
            $productIds,
            array_map('intval', $connection->fetchCol(
                $connection->select()->from($lessDaysTable, ['product_id'])
                    ->where('productlabel_id = ?', $labelId)
            ))
        );

        if ($label->getData('category_group')) {
            $categoryIds = explode(',', (string)$label->getData('category_group'));
            $categoryIds = array_filter(array_map('intval', $categoryIds));
            if ($categoryIds) {
                $categoryProductTable = $this->resourceConnection->getTableName('catalog_category_product');
                $productIds = array_merge(
                    $productIds,
                    array_map('intval', $connection->fetchCol(
                        $connection->select()->from($categoryProductTable, ['product_id'])
                            ->where('category_id IN (?)', $categoryIds)
                    ))
                );
            }
        }

        if ($label->getData('smart_template')) {
            $productIds = array_merge(
                $productIds,
                $this->smartTemplateEvaluator->getMatchingProductIds($label)
            );
        }

        $productIds = array_merge($productIds, $this->catalogRuleLabelRepository->getProductIdsByLabelId($labelId));

        if ($label->getData('conditions_serialized')) {
            $conditionIds = $this->getConditionMatchingProductIds($label);
            if ($productIds) {
                $productIds = array_intersect($productIds, $conditionIds);
            } else {
                $productIds = $conditionIds;
            }
        }

        $productIds = $this->inheritanceResolver->expandProductIds(
            $productIds,
            (string)$label->getData('variant_inheritance')
        );

        return array_values(array_unique(array_filter(array_map('intval', $productIds))));
    }

    /**
     * @return int[]
     */
    private function getConditionMatchingProductIds(ProductLabel $label): array
    {
        $rule = $this->labelRuleFactory->create()->loadFromLabel($label);
        if (!$label->getData('conditions_serialized')) {
            return [];
        }

        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect('*');

        $matched = [];
        foreach ($collection as $product) {
            if ($rule->validateProduct($product)) {
                $matched[] = (int)$product->getId();
            }
        }

        return $matched;
    }

    /**
     * @param int[] $productIds
     */
    private function insertIndexRows(ProductLabel $label, array $productIds): void
    {
        if (!$productIds || !$this->isLabelScheduledActive($label)) {
            return;
        }

        $storeIds = $this->getStoreIdsForLabel($label);
        $groupIds = $this->getCustomerGroupIdsForLabel($label);
        $rows = [];

        foreach ($productIds as $productId) {
            foreach ($storeIds as $storeId) {
                foreach ($groupIds as $groupId) {
                    $rows[] = $this->buildIndexRow($label, $productId, $storeId, $groupId);
                }
            }
        }

        if ($rows) {
            $connection = $this->resourceConnection->getConnection();
            $connection->insertOnDuplicate(
                $this->resourceConnection->getTableName(self::INDEX_TABLE),
                $rows
            );
        }
    }

    private function buildIndexRow(ProductLabel $label, int $productId, int $storeId, int $groupId): array
    {
        return [
            'product_id' => $productId,
            'store_id' => $storeId,
            'customer_group_id' => $groupId,
            'productlabel_id' => (int)$label->getId(),
            'productlabel_name' => (string)$label->getData('productlabel_name'),
            'label_type' => (string)($label->getData('label_type') ?: 'image'),
            'label_image' => (string)$label->getData('label_image'),
            'label_text' => (string)$label->getData('label_text'),
            'css_class' => (string)$label->getData('css_class'),
            'text_color' => (string)$label->getData('text_color'),
            'bg_color' => (string)$label->getData('bg_color'),
            'font_size' => (string)$label->getData('font_size'),
            'label_position' => (string)$label->getData('label_position'),
            'sortorder' => (int)$label->getData('sortorder'),
            'link_url' => (string)$label->getData('link_url'),
            'link_target' => (string)($label->getData('link_target') ?: '_self'),
            'alt_text' => (string)$label->getData('alt_text'),
            'designer_shape' => (string)($label->getData('designer_shape') ?: 'pill'),
            'designer_config' => (string)$label->getData('designer_config'),
        ];
    }

    private function isLabelScheduledActive(ProductLabel $label): bool
    {
        if ((int)$label->getData('is_active') !== 1) {
            return false;
        }

        $now = time();
        $from = $label->getData('date_from');
        $to = $label->getData('date_to');

        if ($from && strtotime((string)$from) > $now) {
            return false;
        }
        if ($to && strtotime((string)$to) < $now) {
            return false;
        }

        return true;
    }

    /**
     * @return int[]
     */
    private function getStoreIdsForLabel(ProductLabel $label): array
    {
        $storeIdsRaw = trim((string)$label->getData('store_ids'));
        if ($storeIdsRaw === '') {
            $ids = [];
            foreach ($this->storeManager->getStores() as $store) {
                $ids[] = (int)$store->getId();
            }
            return $ids ?: [0];
        }

        return array_map('intval', explode(',', $storeIdsRaw));
    }

    /**
     * @return int[]
     */
    private function getCustomerGroupIdsForLabel(ProductLabel $label): array
    {
        $groupIdsRaw = trim((string)$label->getData('customer_group_ids'));
        if ($groupIdsRaw === '') {
            $groups = $this->groupManagement->getLoggedInGroups();
            $ids = [(int)$this->groupManagement->getNotLoggedInGroup()->getId()];
            foreach ($groups as $group) {
                $ids[] = (int)$group->getId();
            }
            return array_unique($ids);
        }

        return array_map('intval', explode(',', $groupIdsRaw));
    }
}
