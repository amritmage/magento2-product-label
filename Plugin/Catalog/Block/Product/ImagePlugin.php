<?php

namespace Razecode\ProductLabel\Plugin\Catalog\Block\Product;

use Magento\Catalog\Block\Product\Image;
use Razecode\ProductLabel\Block\Product\ProductLabel as ProductLabelBlock;

class ImagePlugin
{
    /**
     * @var ProductLabelBlock
     */
    private $productLabelBlock;

    public function __construct(ProductLabelBlock $productLabelBlock)
    {
        $this->productLabelBlock = $productLabelBlock;
    }

    /**
     * @param Image $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(Image $subject, $result)
    {
        if (!$this->productLabelBlock->isEnable()) {
            return $result;
        }

        $product = $subject->getProduct();
        if (!$product || !$product->getId()) {
            return $result;
        }

        $labelsHtml = $this->productLabelBlock->getProductLabelImage($product);

        return $result . ($labelsHtml ?: '');
    }
}
