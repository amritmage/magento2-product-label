<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Razecode\ProductLabel\Model\LabelProvider;
use Razecode\ProductLabel\Model\LabelRenderer;

class Preview extends AbstractProductLabel
{
    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var LabelProvider
     */
    private $labelProvider;

    /**
     * @var LabelRenderer
     */
    private $labelRenderer;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        ProductRepositoryInterface $productRepository,
        LabelProvider $labelProvider,
        LabelRenderer $labelRenderer
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->productRepository = $productRepository;
        $this->labelProvider = $labelProvider;
        $this->labelRenderer = $labelRenderer;
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();
        $sku = (string)$this->getRequest()->getParam('sku');
        $labelId = (int)$this->getRequest()->getParam('productlabel_id');

        try {
            $product = $this->productRepository->get($sku);
            $labels = $this->labelProvider->getLabelsForProduct((int)$product->getId());

            if ($labelId) {
                $labels = array_values(array_filter(
                    $labels,
                    static fn($row) => (int)$row['productlabel_id'] === $labelId
                ));
            }

            return $result->setData([
                'success' => true,
                'html' => $this->labelRenderer->render(
                    $labels,
                    'razecode-productlabel-wrapper promotion preview',
                    false,
                    (int)$product->getId()
                ),
            ]);
        } catch (\Exception $e) {
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
