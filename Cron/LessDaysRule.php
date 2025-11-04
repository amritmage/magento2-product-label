<?php

namespace Razecode\ProductLabel\Cron;

use Razecode\ProductLabel\Model\ProductLabelFactory;

class LessDaysRule {

    protected $_logger;

    /**
     * @var \Razecode\ProductLabel\Model\ProductLabelFactory
     */
    protected $_modelLabelsFactory;

    protected $_objectManager = null;

    /**
     * \Magento\Backend\Helper\Js $jsHelper
     * @param Action\Context $context
     * @param ProductLabelFactory $modelLabelsFactory
     */
    public function __construct(
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\ObjectManagerInterface $objectManager,
        ProductLabelFactory $modelLabelsFactory
    ) {
        $this->_modelLabelsFactory = $modelLabelsFactory;
        $this->_logger = $logger;
        $this->_objectManager = $objectManager;
    }
    public function execute() {
        $model = $this->_objectManager->create('Razecode\ProductLabel\Model\ProductLabel');
        $LabelFactory = $this->_modelLabelsFactory->create();
        $labelCollection = $LabelFactory->getCollection()
                    ->addFieldToFilter('less_days', array('gt' => 0))
                    ->addFieldToFilter('is_active', array('eq' => 1)); 
        if(count($labelCollection->getData())) {
            foreach ($labelCollection as $label) {
                $curDate    = date("Y-m-d h:i:s"); 
                $from       = date('Y-m-d h:i:s', strtotime($curDate. ' - '.$label['less_days'].' days'));
                
                $productCollection = $this->_objectManager->create('Magento\Catalog\Model\ResourceModel\Product\Collection')
                ->addAttributeToSelect('entity_id','created_at')
                ->addAttributeToFilter('created_at', array('lt' => $from));
                $productIds = array();
                foreach ($productCollection as $product) {
                   $productIds[] = $product['entity_id'];
                }
                $this->saveLessDaysProducts($model, $productIds, $label['ProductLabel_id']);
            }
        }
        return $this;
    }

    public function saveLessDaysProducts($model, $productIds, $labelId) {
        $oldProducts = (array) $model->getLessDaysProductscron($labelId);
        $newProducts = (array) $productIds;

        $this->_resources = \Magento\Framework\App\ObjectManager::getInstance()->get('Magento\Framework\App\ResourceConnection');
        $connection = $this->_resources->getConnection();

        $table = $this->_resources->getTableName('razecode_productlabel_product_rel_less_days');
        $insert = array_diff($newProducts, $oldProducts);
        $delete = array_diff($oldProducts, $newProducts);

        if ($delete) {
            $where = ['productlabel_id = ?' => (int)$labelId, 'product_id IN (?)' => $delete];
            $connection->delete($table, $where);
        }

        if ($insert) {
            $data = [];
            foreach ($insert as $product_id) {
                $data[] = ['productlabel_id' => (int)$labelId, 'product_id' => (int)$product_id];
            }
            $connection->insertMultiple($table, $data);
        }
    }
}
