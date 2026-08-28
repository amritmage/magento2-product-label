<?php

namespace Razecode\ProductLabel\Model;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;

class ProductLabel extends AbstractModel implements IdentityInterface
{
    const CACHE_TAG = 'razecode_products_grid';

    /**
     * @var string
     */
    protected $_cacheTag = 'razecode_products_grid';

    /**
     * @var string
     */
    protected $_eventPrefix = 'razecode_products_grid';

    /**
     * @var CategoryLabelProvider
     */
    private $categoryLabelProvider;

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        CategoryLabelProvider $categoryLabelProvider,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->categoryLabelProvider = $categoryLabelProvider;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    protected function _construct(): void
    {
        $this->_init('Razecode\ProductLabel\Model\ResourceModel\ProductLabel');
    }

    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    public function getProducts(ProductLabel $object): array
    {
        $tbl = $this->getResource()->getTable(\Razecode\ProductLabel\Model\ResourceModel\ProductLabel::TBL_ATT_PRODUCT);
        $select = $this->getResource()->getConnection()->select()
            ->from($tbl, ['product_id'])
            ->where('productlabel_id = ?', (int)$object->getId());

        return $this->getResource()->getConnection()->fetchCol($select);
    }

    public function getLessDaysProducts(ProductLabel $object): array
    {
        $tbl = $this->getResource()->getTable('razecode_productlabel_product_rel_less_days');
        $select = $this->getResource()->getConnection()->select()
            ->from($tbl, ['product_id'])
            ->where('productlabel_id = ?', (int)$object->getId());

        return $this->getResource()->getConnection()->fetchCol($select);
    }

    public function getLessDaysProductscron($labelId): array
    {
        $tbl = $this->getResource()->getTable('razecode_productlabel_product_rel_less_days');
        $select = $this->getResource()->getConnection()->select()
            ->from($tbl, ['product_id'])
            ->where('productlabel_id = ?', (int)$labelId);

        return $this->getResource()->getConnection()->fetchCol($select);
    }

    public function getProductLabel($productId): array
    {
        $connection = $this->getResource()->getConnection();
        $relTable = $this->getResource()->getTable('razecode_productlabel_product_rel');
        $labelTable = $this->getResource()->getTable('razecode_productlabel');

        $select = $connection->select()
            ->from(['epr' => $relTable], [])
            ->join(
                ['ep' => $labelTable],
                'epr.productlabel_id = ep.productlabel_id',
                ['productlabel_id', 'label_position', 'label_image']
            )
            ->where('epr.product_id = ?', (int)$productId)
            ->where('ep.is_active = ?', 1)
            ->group('ep.sortorder');

        return $connection->fetchAll($select);
    }

    public function getProductLessDaysLabel($productId): array
    {
        $connection = $this->getResource()->getConnection();
        $relTable = $this->getResource()->getTable('razecode_productlabel_product_rel_less_days');
        $labelTable = $this->getResource()->getTable('razecode_productlabel');

        $select = $connection->select()
            ->from(['epr' => $relTable], [])
            ->join(
                ['ep' => $labelTable],
                'epr.productlabel_id = ep.productlabel_id',
                ['productlabel_id', 'label_position', 'label_image']
            )
            ->where('epr.product_id = ?', (int)$productId)
            ->where('ep.is_active = ?', 1)
            ->group('ep.sortorder');

        return $connection->fetchAll($select);
    }

    public function getProductCategoryLabelData($categoryIds): array
    {
        return $this->categoryLabelProvider->getLabelsForCategories((array)$categoryIds);
    }

    public function getPromotionLabel($rules)
    {
        if (!$rules) {
            return [];
        }

        $labelIds = array_unique(explode(',', (string)$rules));
        $tbl = $this->getResource()->getTable('razecode_productlabel');
        $connection = $this->getResource()->getConnection();
        $labelArray = [];

        foreach ($labelIds as $labelId) {
            if (!is_numeric($labelId)) {
                continue;
            }
            $select = $connection->select()
                ->from($tbl)
                ->where('productlabel_id = ?', (int)$labelId);
            foreach ($connection->fetchAll($select) as $label) {
                $labelArray[] = $label;
            }
        }

        return $labelArray;
    }
}
