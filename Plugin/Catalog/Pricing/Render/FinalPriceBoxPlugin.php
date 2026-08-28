<?php

namespace Razecode\ProductLabel\Plugin\Catalog\Pricing\Render;

use Magento\Catalog\Pricing\Render\FinalPriceBox;
use Razecode\ProductLabel\Block\Product\ProductLabel as ProductLabelBlock;

class FinalPriceBoxPlugin
{
    private $productLabelBlock;

    public function __construct(ProductLabelBlock $productLabelBlock)
    {
        $this->productLabelBlock = $productLabelBlock;
    }

    public function afterToHtml(FinalPriceBox $subject, $result)
    {
        $product = $subject->getSaleableItem();
        if (!$product || !$product->getId()) {
            return $result;
        }

        $labelsHtml = $this->productLabelBlock->getAfterPriceLabels($product);
        return $result . ($labelsHtml ?: '');
    }
}
