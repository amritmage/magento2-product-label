<?php

namespace Razecode\ProductLabel\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Razecode\ProductLabel\Model\ProductLabel\Source\VariantInheritance;

class InheritanceMode implements OptionSourceInterface
{
    /**
     * @var VariantInheritance
     */
    private $variantInheritance;

    public function __construct(VariantInheritance $variantInheritance)
    {
        $this->variantInheritance = $variantInheritance;
    }

    public function toOptionArray()
    {
        $options = [];
        foreach ($this->variantInheritance->toOptionArray() as $option) {
            if ($option['value'] === VariantInheritance::USE_CONFIG || $option['value'] === VariantInheritance::NONE) {
                continue;
            }
            $options[] = $option;
        }
        return $options;
    }
}
