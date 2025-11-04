<?php

namespace Razecode\ProductLabel\Model;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractModel;

class ProductLabel extends AbstractModel implements IdentityInterface
{

    /**
     * CMS page cache tag
     */
    const CACHE_TAG = 'razecode_products_grid';

    /**
     * @var string
     */
    protected $_cacheTag = 'razecode_products_grid';

    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = 'razecode_products_grid';

    protected $_labels;

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('Razecode\ProductLabel\Model\ResourceModel\ProductLabel');
        $tbl = $this->getResource()->getTable('razecode_productlabel');
        $select = $this->getResource()->getConnection()->select()->from($tbl)->columns(array('productlabel_id', 'label_position', 'label_image', 'category_group'))->where("is_active = 1");
        $labels = $this->getResource()->getConnection()->fetchAll($select);
        foreach ($labels as $label) {
            if(isset($label['category_group'])) {
                $categoriesArray = explode(',', $label['category_group']);
                $label['category_group'] = $categoriesArray;
                $this->_labels[] = $label;
            }
        }
    }

    /**
     * Return unique ID(s) for each object in system
     *
     * @return array
     */
    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
    * Get Old Products id which is assing to the label
    */
    public function getProducts(ProductLabel $object): array
    {
        $tbl = $this->getResource()->getTable(\Razecode\ProductLabel\Model\ResourceModel\ProductLabel::TBL_ATT_PRODUCT);
        $select = $this->getResource()->getConnection()->select()->from(
            $tbl,
            ['product_id']
        )
        ->where(
            'productlabel_id = ?',
            (int)$object->getId()
        );
        return $this->getResource()->getConnection()->fetchCol($select);
    }

    /**
    * Get Less days products which is assign to the label
    */
    public function getLessDaysProducts(ProductLabel $object): array
    {
        $tbl = $this->getResource()->getTable('razecode_productlabel_product_rel_less_days');
        $select = $this->getResource()->getConnection()->select()->from(
            $tbl,
            ['product_id']
        )
        ->where(
            'productlabel_id = ?',
            (int)$object->getId()
        );
        return $this->getResource()->getConnection()->fetchCol($select);
    }

    /**
    * Get Less days products which is assign to the label via cron
    */
     public function getLessDaysProductscron($labelId): array
     {
        $tbl = $this->getResource()->getTable('razecode_productlabel_product_rel_less_days');
        $select = $this->getResource()->getConnection()->select()->from(
            $tbl,
            ['product_id']
        )
        ->where(
            'productlabel_id = ?',
            (int)$labelId
        );
        return $this->getResource()->getConnection()->fetchCol($select);
    }

    /**
    * Get Products id which is assing to the label for the Assign Product rule
    */
    public function getProductLabel($productId): array
    {
        $select = $this->getResource()->getConnection()->select()
            ->from(
                ['epr' => 'razecode_productlabel_product_rel'],
                ['ep.label_image','ep.label_position']
            )->join(
                 ['ep'=>'razecode_productlabel'],
                "epr.productlabel_id = ep.productlabel_id", []
                )->columns(array('productlabel_id', 'ep.label_position', 'ep.label_image'))->where("epr.product_id = $productId AND ep.is_active = 1")
            ->group("ep.sortorder");
        return $this->getResource()->getConnection()->fetchAll($select);

    }

    /**
    * Get Less Days Products id which is assing to the label for the Assign Product rule
    */
    public function getProductLessDaysLabel($productId): array
    {
        $select = $this->getResource()->getConnection()->select()
            ->from(
                ['epr' => 'razecode_productlabel_product_rel_less_days'],
                ['ep.label_image','ep.label_position']
            )->join(
                 ['ep'=>'razecode_productlabel'],
                 "epr.productlabel_id = ep.productlabel_id", []
                )->columns(array('productlabel_id', 'ep.label_position', 'ep.label_image'))->where("epr.product_id = $productId AND ep.is_active = 1")
            ->group("ep.sortorder");
        return $this->getResource()->getConnection()->fetchAll($select);

    }

    /**
    * Get Label html per product for the assign category rule
    */
    public function getProductCategoryLabelData($categoryIds): array
    {
        $labelData = array();

        foreach ($categoryIds as $categoryId) {
            if($categoryId != 2) {
                foreach ($this->_labels as $label) {
                    if (in_array($categoryId, $label['category_group'])) {
                        $labelData[] = $label;
                    }
                }
            }
        }
        return $labelData;
    }

    /**
    * Get array of label for the catalog rule per product
    */
    public function getPromotionLabel($rules) {
        if($rules) {
            $labelIds = explode(",", $rules);
            $uniquelabelArray = array_unique($labelIds);
            $tbl = $this->getResource()->getTable('razecode_productlabel');
            $labelArray = array();
            foreach ($uniquelabelArray as $labelId) {
                $select = $this->getResource()->getConnection()->select()->from(
                    $tbl
                ) ->where("productlabel_id = $labelId");
                $labelData = $this->getResource()->getConnection()->fetchAll($select);
                foreach ($labelData as $label) {
                    $labelArray[] =  $label;
                }
            }
            return $labelArray;
        }
    }
}
