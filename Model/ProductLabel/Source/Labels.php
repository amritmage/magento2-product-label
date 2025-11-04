<?php

/**
 * Source model for get the label array in catalog rule form
 */

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Framework\Option\ArrayInterface;

class Labels implements ArrayInterface{
    
    protected $_ProductLabelFactory;
    protected $_ProductLabelCollectionFactory;
    
    public function __construct(
        \Razecode\ProductLabel\Model\ResourceModel\ProductLabel\CollectionFactory $ProductLabelCollectionFactory,
        \Razecode\ProductLabel\Model\ProductLabelFactory $ProductLabelFactory
    ) {
        $this->_ProductLabelCollectionFactory = $ProductLabelCollectionFactory;
        $this->_ProductLabelFactory = $ProductLabelFactory;
    }

    /**
    * Get Label collection
    */
    public function getLabelCollection() {
        $collection = $this->_ProductLabelCollectionFactory->create();
        $collection->addFieldToSelect('productlabel_id')->addFieldToSelect('is_active')->addFieldToSelect('productlabel_name')
                    ->addFieldToFilter('is_active', 1);
        return $collection;
    }
 
    /**
    * Convert label collection in array
    */
    private function _toArray() {
        $labelCollection = $this->getLabelCollection();
        $labelList = array();
        foreach ($labelCollection as $label){
           $labelList[$label->getProductLabelId()] = $label->getProductLabelName();
        }
        return $labelList;
    }
 
    public function toOptionArray() {
        $arr = $this->_toArray();
        $ret = [];
        foreach ($arr as $key => $value){
            $ret[] = [
                'value' => $key,
                'label' => $value
            ];
        }    
        return $ret;
    }
}