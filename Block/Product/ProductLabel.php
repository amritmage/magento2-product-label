<?php

namespace Razecode\ProductLabel\Block\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;
use Razecode\ProductLabel\Model\LabelProvider;
use Razecode\ProductLabel\Model\LabelRenderer;

class ProductLabel extends Template
{
    const XML_PATH = 'productlabel/general/';

    private $labelProvider;
    private $labelRenderer;
    private $scopeConfig;
    private $logger;
    private $registry;
    private $customerSession;

    public function __construct(
        Template\Context $context,
        LabelProvider $labelProvider,
        LabelRenderer $labelRenderer,
        ScopeConfigInterface $scopeConfig,
        LoggerInterface $logger,
        \Magento\Framework\Registry $registry,
        \Magento\Customer\Model\Session $customerSession,
        array $data = []
    ) {
        $this->labelProvider = $labelProvider;
        $this->labelRenderer = $labelRenderer;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $logger;
        $this->registry = $registry;
        $this->customerSession = $customerSession;
        parent::__construct($context, $data);
    }

    public function getProductLabelImage($product = null, ?string $positionFilter = null)
    {
        return $this->renderLabels($product, 'image', $positionFilter);
    }

    public function getAfterPriceLabels($product = null)
    {
        return $this->renderLabels($product, 'afterprice', 'afterprice');
    }

    private function renderLabels($product = null, string $context = 'image', ?string $positionFilter = null): string
    {
        try {
            if (!$this->isEnabledForContext($context)) {
                return '';
            }

            if ($product === null) {
                $product = $this->registry->registry('current_product');
                $wrapperClass = 'razecode-productlabel-wrapper promotion product';
            } else {
                $wrapperClass = 'razecode-productlabel-wrapper promotion category';
            }

            if (!$product || !$product->getId()) {
                return '';
            }

            $storeId = (int)$this->_storeManager->getStore()->getId();
            $groupId = $this->customerSession->isLoggedIn()
                ? (int)$this->customerSession->getCustomer()->getGroupId() : 0;

            $labels = $this->labelProvider->getLabelsForProduct(
                (int)$product->getId(),
                $storeId,
                $groupId,
                $positionFilter
            );

            if ($positionFilter === null) {
                $labels = array_values(array_filter(
                    $labels,
                    static fn($row) => ($row['label_position'] ?? '') !== 'afterprice'
                ));
            }

            $track = $this->scopeConfig->isSetFlag(self::XML_PATH . 'enable_analytics', ScopeInterface::SCOPE_STORE);

            return $this->labelRenderer->render(
                $labels,
                $wrapperClass,
                $track,
                (int)$product->getId()
            );
        } catch (\Exception $e) {
            $this->logger->error('Razecode ProductLabel render error: ' . $e->getMessage());
            return '';
        }
    }

    public function isEnable()
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH . 'enable', ScopeInterface::SCOPE_STORE);
    }

    private function isEnabledForContext(string $context): bool
    {
        if (!$this->isEnable()) {
            return false;
        }

        $map = [
            'image' => 'enable_category',
            'product' => 'enable_product',
            'afterprice' => 'enable_product',
            'search' => 'enable_search',
            'related' => 'enable_related',
        ];

        $configKey = $map[$context] ?? 'enable_category';
        return $this->scopeConfig->isSetFlag(self::XML_PATH . $configKey, ScopeInterface::SCOPE_STORE);
    }

    public function getLabelsAsArray(Product $product): array
    {
        $storeId = (int)$this->_storeManager->getStore()->getId();
        $groupId = $this->customerSession->isLoggedIn()
            ? (int)$this->customerSession->getCustomer()->getGroupId() : 0;

        return $this->labelProvider->getLabelsForProduct((int)$product->getId(), $storeId, $groupId);
    }
}
