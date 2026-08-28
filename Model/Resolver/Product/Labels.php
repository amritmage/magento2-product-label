<?php

namespace Razecode\ProductLabel\Model\Resolver\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Razecode\ProductLabel\Helper\Data as DataHelper;
use Razecode\ProductLabel\Model\LabelProvider;

class Labels implements ResolverInterface
{
    private $labelProvider;
    private $dataHelper;

    public function __construct(LabelProvider $labelProvider, DataHelper $dataHelper)
    {
        $this->labelProvider = $labelProvider;
        $this->dataHelper = $dataHelper;
    }

    public function resolve(Field $field, $context, ResolveInfo $info, array $value = null, array $args = null)
    {
        if (!isset($value['model']) || !($value['model'] instanceof Product)) {
            return [];
        }

        /** @var Product $product */
        $product = $value['model'];
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        $groupId = (int)$context->getExtensionAttributes()->getCustomerGroupId();

        $labels = $this->labelProvider->getLabelsForProduct((int)$product->getId(), $storeId, $groupId);
        $baseUrl = $this->dataHelper->getBaseUrl();
        $result = [];

        foreach ($labels as $label) {
            $image = (string)($label['label_image'] ?? '');
            $result[] = [
                'label_id' => (int)($label['productlabel_id'] ?? 0),
                'name' => (string)($label['productlabel_name'] ?? ''),
                'type' => (string)($label['label_type'] ?? 'image'),
                'text' => (string)($label['label_text'] ?? ''),
                'image_url' => $image !== '' ? $baseUrl . ltrim($image, '/') : '',
                'position' => (string)($label['label_position'] ?? ''),
                'priority' => (int)($label['sortorder'] ?? 0),
                'link_url' => (string)($label['link_url'] ?? ''),
                'link_target' => (string)($label['link_target'] ?? '_self'),
                'css_class' => (string)($label['css_class'] ?? ''),
                'text_color' => (string)($label['text_color'] ?? ''),
                'bg_color' => (string)($label['bg_color'] ?? ''),
                'font_size' => (string)($label['font_size'] ?? ''),
                'alt_text' => (string)($label['alt_text'] ?? ''),
            ];
        }

        return $result;
    }
}
