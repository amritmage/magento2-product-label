<?php

namespace Razecode\ProductLabel\Model;

use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Razecode\ProductLabel\Helper\Data as DataHelper;

class LabelRenderer
{
    /**
     * @var DataHelper
     */
    private $dataHelper;

    /**
     * @var Escaper
     */
    private $escaper;

    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    public function __construct(DataHelper $dataHelper, Escaper $escaper, UrlInterface $urlBuilder)
    {
        $this->dataHelper = $dataHelper;
        $this->escaper = $escaper;
        $this->urlBuilder = $urlBuilder;
    }

    /**
     * @param array $labels
     * @param string $wrapperClass
     * @param bool $trackAnalytics
     * @param int $productId
     * @return string
     */
    public function render(array $labels, string $wrapperClass = '', bool $trackAnalytics = false, int $productId = 0): string
    {
        if (!$labels) {
            return '';
        }

        $grouped = [];
        foreach ($labels as $label) {
            $position = (string)($label['label_position'] ?? 'topleft');
            $grouped[$position][] = $label;
        }

        $html = '';
        $baseUrl = $this->dataHelper->getBaseUrl();

        foreach ($grouped as $position => $positionLabels) {
            $html .= '<div class="' . $this->escaper->escapeHtmlAttr(trim($wrapperClass . ' ' . $position)) . '">';
            foreach ($positionLabels as $label) {
                $html .= $this->renderSingleLabel($label, $baseUrl, $trackAnalytics, $productId);
            }
            $html .= '</div>';
        }

        return $html;
    }

    /**
     * @param array $label
     * @param string $baseUrl
     * @param bool $trackAnalytics
     * @param int $productId
     * @return string
     */
    public function renderSingleLabel(array $label, string $baseUrl = '', bool $trackAnalytics = false, int $productId = 0): string
    {
        if ($baseUrl === '') {
            $baseUrl = $this->dataHelper->getBaseUrl();
        }

        $type = (string)($label['label_type'] ?? 'image');
        $labelId = (int)($label['productlabel_id'] ?? 0);
        $trackAttrs = '';

        if ($trackAnalytics && $labelId && $productId) {
            $trackUrl = $this->urlBuilder->getUrl('razecode/productlabel/track');
            $trackAttrs = sprintf(
                ' data-label-id="%d" data-product-id="%d" data-track-url="%s"',
                $labelId,
                $productId,
                $this->escaper->escapeUrl($trackUrl)
            );
        }

        $inner = '';
        switch ($type) {
            case 'text':
                $style = $this->buildInlineStyle($label);
                $inner = '<span class="razecode-productlabel label-text ' . $this->escaper->escapeHtmlAttr((string)($label['css_class'] ?? '')) . '" style="' . $this->escaper->escapeHtmlAttr($style) . '">'
                    . $this->escaper->escapeHtml((string)($label['label_text'] ?? ''))
                    . '</span>';
                break;
            case 'css':
                $style = $this->buildInlineStyle($label);
                $text = (string)($label['label_text'] ?? '');
                $shapeClass = 'shape-' . ($label['designer_shape'] ?? 'pill');
                $inner = '<span class="razecode-productlabel label-css ' . $shapeClass . ' '
                    . $this->escaper->escapeHtmlAttr((string)($label['css_class'] ?? 'label-badge')) . '" style="'
                    . $this->escaper->escapeHtmlAttr($style) . '">'
                    . $this->escaper->escapeHtml($text)
                    . '</span>';
                break;
            default:
                $image = ltrim((string)($label['label_image'] ?? ''), '/');
                if ($image === '') {
                    return '';
                }
                $alt = (string)($label['alt_text'] ?? __('Product Label'));
                $inner = '<img src="' . $this->escaper->escapeUrl($baseUrl . $image) . '" alt="'
                    . $this->escaper->escapeHtmlAttr($alt) . '" class="label-image"/>';
                break;
        }

        $link = trim((string)($label['link_url'] ?? ''));
        if ($link !== '') {
            $target = (string)($label['link_target'] ?? '_self');
            return '<a href="' . $this->escaper->escapeUrl($link) . '" target="' . $this->escaper->escapeHtmlAttr($target)
                . '" class="razecode-label-link"' . $trackAttrs . '>' . $inner . '</a>';
        }

        return '<span class="razecode-label-item"' . $trackAttrs . '>' . $inner . '</span>';
    }

    private function buildInlineStyle(array $label): string
    {
        $parts = [];
        if (!empty($label['text_color'])) {
            $parts[] = 'color:' . $label['text_color'];
        }
        if (!empty($label['bg_color'])) {
            $parts[] = 'background-color:' . $label['bg_color'];
        }
        if (!empty($label['font_size'])) {
            $parts[] = 'font-size:' . $label['font_size'];
        }

        $shape = (string)($label['designer_shape'] ?? 'pill');
        switch ($shape) {
            case 'pill':
                $parts[] = 'border-radius:20px';
                $parts[] = 'padding:6px 12px';
                break;
            case 'circle':
                $parts[] = 'border-radius:50%';
                $parts[] = 'padding:16px';
                $parts[] = 'min-width:48px';
                $parts[] = 'text-align:center';
                break;
            case 'ribbon':
                $parts[] = 'border-radius:0';
                $parts[] = 'transform:rotate(-8deg)';
                $parts[] = 'box-shadow:0 2px 4px rgba(0,0,0,.2)';
                break;
            default:
                $parts[] = 'border-radius:3px';
                $parts[] = 'padding:4px 8px';
                break;
        }

        $parts[] = 'display:inline-block';
        $parts[] = 'font-weight:700';

        return implode(';', $parts);
    }
}
