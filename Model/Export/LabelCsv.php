<?php

namespace Razecode\ProductLabel\Model\Export;

use Razecode\ProductLabel\Model\ResourceModel\ProductLabel\CollectionFactory;

class LabelCsv
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    public function __construct(CollectionFactory $collectionFactory)
    {
        $this->collectionFactory = $collectionFactory;
    }

    public function export(): string
    {
        $collection = $this->collectionFactory->create();
        $headers = [
            'productlabel_id', 'productlabel_name', 'is_active', 'label_type', 'label_image', 'label_text',
            'css_class', 'text_color', 'bg_color', 'font_size', 'label_position', 'sortorder', 'less_days',
            'category_group', 'date_from', 'date_to', 'store_ids', 'customer_group_ids', 'smart_template',
            'stock_threshold', 'link_url', 'link_target', 'alt_text', 'designer_shape', 'designer_config',
            'variant_inheritance',
        ];

        $lines = [implode(',', $headers)];
        foreach ($collection as $item) {
            $row = [];
            foreach ($headers as $header) {
                $value = str_replace('"', '""', (string)$item->getData($header));
                $row[] = '"' . $value . '"';
            }
            $lines[] = implode(',', $row);
        }

        return implode("\n", $lines);
    }
}
