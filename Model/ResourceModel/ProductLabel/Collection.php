<?php
namespace Razecode\ProductLabel\Model\ResourceModel\ProductLabel;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'productlabel_id';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('Razecode\ProductLabel\Model\ProductLabel', 'Razecode\ProductLabel\Model\ResourceModel\ProductLabel');
    }
}
