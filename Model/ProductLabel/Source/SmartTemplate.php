<?php

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Framework\Data\OptionSourceInterface;

class SmartTemplate implements OptionSourceInterface
{
    public const SALE = 'sale';
    public const NEW_PRODUCT = 'new';
    public const LOW_STOCK = 'low_stock';
    public const BESTSELLER = 'bestseller';

    public function toOptionArray()
    {
        return [
            ['value' => '', 'label' => __('-- None --')],
            ['value' => self::SALE, 'label' => __('On Sale')],
            ['value' => self::NEW_PRODUCT, 'label' => __('New Product')],
            ['value' => self::LOW_STOCK, 'label' => __('Low Stock')],
            ['value' => self::BESTSELLER, 'label' => __('Bestseller')],
        ];
    }
}
