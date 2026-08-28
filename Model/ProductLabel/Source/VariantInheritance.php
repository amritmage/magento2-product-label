<?php

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Framework\Data\OptionSourceInterface;

class VariantInheritance implements OptionSourceInterface
{
    public const USE_CONFIG = 'use_config';
    public const NONE = 'none';
    public const PARENT_TO_CHILD = 'parent_to_child';
    public const CHILD_TO_PARENT = 'child_to_parent';
    public const BOTH = 'both';

    public function toOptionArray()
    {
        return [
            ['value' => self::USE_CONFIG, 'label' => __('Use Config Settings')],
            ['value' => self::NONE, 'label' => __('No Inheritance')],
            ['value' => self::PARENT_TO_CHILD, 'label' => __('Parent → Variants')],
            ['value' => self::CHILD_TO_PARENT, 'label' => __('Variant → Parent')],
            ['value' => self::BOTH, 'label' => __('Both Directions')],
        ];
    }
}
