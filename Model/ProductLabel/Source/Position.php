<?php

/**
 * Source model for Position options
 */

namespace Razecode\ProductLabel\Model\ProductLabel\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;


class Position extends AbstractSource
{
    /**
     * @var array $options
     */
    protected $options;

    /**
     * Get Options
     *
     * @return array
     */
    public function getAllOptions()
    {
        if ($this->options == null) {
            $this->options = [
                ['value' => '', 'label' => 'Select Position'],
                ['value' => 'topleft', 'label' => 'Top Left'],
                ['value' => 'topright', 'label' => 'Top right'],
                ['value' => 'bottomleft', 'label' => 'Bottom Left'],
                ['value' => 'bottomright', 'label' => 'Bottom Right'],
                ['value' => 'afterprice', 'label' => 'After Price']
            ];
        }
        return $this->options;
    }
}