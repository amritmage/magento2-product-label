<?php

namespace Razecode\ProductLabel\Block\Product;

use Magento\Framework\Json\EncoderInterface;

class ProductLabel extends \Magento\Framework\View\Element\Template
{

    protected $_productIds;

    protected $storeManager;

    protected $timezoneInterface;

    protected $_customerSession;

    protected $scopeConfig;

    protected $_objectManager = null;

    protected $_productRepository;

    protected $messageManager;

    private $logger;

    /**
     * @var \Razecode\ProductLabel\Helper\Data
     */
    private $dataHelper;

    protected $_registry;

    protected $_productlabel;

    protected $_resourceConnection;

   const XML_PATH = 'productlabel/general/';

    /**
     * @param \Magento\Catalog\Block\Product\Context $context
     * @param array $data
      * @param \Razecode\ProductLabel\Helper\Data $dataHelper
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        EncoderInterface $jsonEncoder,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Catalog\Model\CategoryRepository $categoryRepository,
        \Magento\Framework\App\Request\Http $request,
        \Magento\Catalog\Model\ProductFactory $productFactory,
        \Magento\Catalog\Block\Product\Context $context,
        \Magento\Framework\ObjectManagerInterface $objectManager,
        \Magento\Catalog\Model\ProductRepository $productRepository,
        \Razecode\ProductLabel\Helper\Data $dataHelper,
        \Psr\Log\LoggerInterface $logger, \Magento\Framework\App\ResourceConnection $resourceConnection,
        \Magento\Framework\Message\ManagerInterface $messageManager, \Magento\Framework\Registry $registry, \Razecode\ProductLabel\Model\ProductLabel $productlabel,
        array $data = []
    ) {
        $this->_jsonEncoder = $jsonEncoder;
        $this->_productFactory = $productFactory;
        $this->_request = $request;
        $this->_customerSession = $customerSession;
        $this->categoryRepository = $categoryRepository;
        $this->_objectManager = $objectManager;
        $this->dataHelper = $dataHelper;
        $this->_productRepository = $productRepository;
        $this->messageManager = $messageManager;
        $this->logger = $logger;
        $this->_registry = $registry;
        $this->_productlabel = $productlabel;
        $this->_resourceConnection = $resourceConnection;

        parent::__construct(
            $context,
            $data
        );
    }

    public function getCurrentPage() {
        return $this->_request->getFullActionName();
    }

    /**
    * Get Current product id
    */
    public function getCurrentProductId() {
        $_registry = $this->_objectManager->get('Magento\Framework\Registry');
        return $_registry->registry('current_product')->getId();
    }

    /**
    * Get label html per product for category and product page
    */
    public function getProductLabelImage($product = null) {
        try {
            $baseUrl = $this->dataHelper->getBaseUrl();

            if (is_null($product)) {
                $product = $this->_registry->registry('current_product');
                $class = "razecode-productlabel-wrapper promotion product";
            } else {
                $class = "razecode-productlabel-wrapper promotion category";
            }

            $productId = $product->getId();

            $rules = $this->getProductRule($productId);

            $labelPromotionsData    = $this->_productlabel->getPromotionLabel($rules);
            $labelProductData       = $this->_productlabel->getProductLabel($productId);
            $labelLesssDaysData     = $this->_productlabel->getProductLessDaysLabel($productId);

            $categoryIds    = $product->getCategoryIds();
            $html = '';

            $labelCategoryData = $this->_productlabel->getProductCategoryLabelData($categoryIds);
            $labelDataMerge = array_merge($labelProductData, $labelLesssDaysData);
            if($labelPromotionsData) {
                $labelDataMerge = array_merge($labelDataMerge, $labelPromotionsData);
            }
            if($labelCategoryData){
                $labelDataMerge = array_merge($labelDataMerge, $labelCategoryData);
            }
            $labelData = $this->unique_multidim_array($labelDataMerge,'productlabel_id');

            $labelGroupPosition = array();
            foreach ($labelData as $label) {
                $labelGroupPosition[$label['label_position']][] = $label;
            }

            foreach ($labelGroupPosition as $position => $labelsArray){
                $html .= '<div class="'.$class.' '.$position.'">';
                foreach ($labelsArray as $_label){
                    $url = $baseUrl.''.$_label['label_image'];
                    $html .= '<img src="'.$url.'" alt="Product Label" class="label-image"/>';
                }
                $html .= '</div>';
            }
            return $html;

        } catch (\Exception $e) {
            $this->messageManager->addError($e->getMessage());
            $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/razecode-productlabel.log');
            $logger = new \Zend_Log();
            $logger->addWriter($writer);
            $logger->info($e->getMessage());
        }
    }

    /**
    * Check module is enable or not
    */
    public function isEnable() {
        return $this->getConfigvalue('enable');
    }

    /**
    * Get Config value dynamically
    */
    public function getConfigvalue($label) {
        $scopeConfig = $this->_objectManager->get('Magento\Framework\App\Config\ScopeConfigInterface');
        $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;
        return $scopeConfig->getValue(self::XML_PATH.$label, $storeScope);
    }

    /**
    * Get Product data by product id
    */
    public function getProductById($id) {
        return $this->_productRepository->getById($id);
    }

    /**
    * Get unique multi dimensional array
    */
    public function unique_multidim_array($array, $key) {
        $temp_array = array();
        $i = 0;
        $key_array = array();

        foreach($array as $val) {
            if (!in_array($val[$key], $key_array)) {
                $key_array[$i] = $val[$key];
                $temp_array[$i] = $val;
            }
            $i++;
        }
        return $temp_array;
    }

    /**
    * Get Customer group id
    */
    public function getGroupId() {
        if($this->_customerSession->isLoggedIn()):
            return $this->_customerSession->getCustomer()->getGroupId();
        else:
            return 0;
        endif;
    }

    public function getProductRule($productId) {
        $connection = $this->_resourceConnection->getConnection();

        $groupId    = $this->getGroupId();
        $sql        = "Select DISTINCT promotion_rule FROM catalogrule INNER JOIN catalogrule_product ON catalogrule.rule_id = catalogrule_product.rule_id WHERE catalogrule.is_active = 1 AND catalogrule_product.product_id = ".$productId." AND catalogrule_product.customer_group_id = ".$groupId." ORDER BY catalogrule_product.product_id";
        $result = $connection->fetchAll($sql);
        $promoString ='';
        foreach ($result as $value) {
            $promoString .= ','.$value['promotion_rule'];
        }
        return trim($promoString,",");
    }
}
