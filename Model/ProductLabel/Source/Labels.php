<?php

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Framework\Option\ArrayInterface;
use Razecode\ProductLabel\Model\ResourceModel\ProductLabel\CollectionFactory;

class Labels implements ArrayInterface
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    public function __construct(CollectionFactory $collectionFactory)
    {
        $this->collectionFactory = $collectionFactory;
    }

    private function toLabelsArray(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToSelect(['productlabel_id', 'productlabel_name']);
        $collection->addFieldToFilter('is_active', 1);

        $labelList = [];
        foreach ($collection as $label) {
            $labelList[$label->getData('productlabel_id')] = $label->getData('productlabel_name');
        }

        return $labelList;
    }

    public function toOptionArray()
    {
        $options = [];
        foreach ($this->toLabelsArray() as $key => $value) {
            $options[] = ['value' => $key, 'label' => $value];
        }

        return $options;
    }
}
