<?php

namespace Razecode\ProductLabel\Model\ResourceModel;

class ProductLabel extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    const TBL_ATT_PRODUCT = 'razecode_productlabel_product_rel';

    protected function _construct()
    {
        $this->_init('razecode_productlabel', 'productlabel_id');
    }

    protected function _afterDelete(\Magento\Framework\Model\AbstractModel $object)
    {
        $connection = $this->getConnection();
        $labelId = (int)$object->getId();

        $connection->delete(
            $this->getTable(self::TBL_ATT_PRODUCT),
            ['productlabel_id = ?' => $labelId]
        );
        $connection->delete(
            $this->getTable('razecode_productlabel_product_rel_less_days'),
            ['productlabel_id = ?' => $labelId]
        );

        return parent::_afterDelete($object);
    }
}
