<?php

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Framework\Data\OptionSourceInterface;

class LabelType implements OptionSourceInterface
{
    public function toOptionArray()
    {
        return [
            ['value' => 'image', 'label' => __('Image')],
            ['value' => 'text', 'label' => __('Text')],
            ['value' => 'css', 'label' => __('CSS Badge')],
        ];
    }
}
