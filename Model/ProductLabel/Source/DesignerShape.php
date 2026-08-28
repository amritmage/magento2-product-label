<?php

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Framework\Data\OptionSourceInterface;

class DesignerShape implements OptionSourceInterface
{
    public const PILL = 'pill';
    public const RIBBON = 'ribbon';
    public const CIRCLE = 'circle';
    public const RECTANGLE = 'rectangle';

    public function toOptionArray()
    {
        return [
            ['value' => self::PILL, 'label' => __('Pill')],
            ['value' => self::RIBBON, 'label' => __('Ribbon')],
            ['value' => self::CIRCLE, 'label' => __('Circle')],
            ['value' => self::RECTANGLE, 'label' => __('Rectangle')],
        ];
    }
}
