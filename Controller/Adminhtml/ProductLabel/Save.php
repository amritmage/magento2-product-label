<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\TestFramework\ErrorLog\Logger;
use Razecode\ProductLabel\Model\ProductLabelFactory;

class Save extends \Magento\Backend\App\Action
{
    /**
     * @var \Magento\Backend\Helper\Js
     */
    protected $_jsHelper;
    
    /**
     * @var \Razecode\ProductLabel\Model\ProductLabelFactory
     */
    protected $_modelLabelsFactory;

    /**
     * \Magento\Backend\Helper\Js $jsHelper
     * @param Action\Context $context
     * @param ProductLabelFactory $modelLabelsFactory
     */
    public function __construct(
        Context $context,
        \Magento\Backend\Helper\Js $jsHelper,
        ProductLabelFactory $modelLabelsFactory
    ) {
        $this->_jsHelper = $jsHelper;
        parent::__construct($context);
        $this->_modelLabelsFactory = $modelLabelsFactory;        
    }

    /**
     * {@inheritdoc}
     */
    protected function _isAllowed() {
        return true;
    }

    /**
     * Save action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute() {
        $data = $this->getRequest()->getPostValue();
        
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        if ($data) {

            /** @var \Razecode\ProductLabel\Model\ProductLabel $model */
            $model = $this->_objectManager->create('Razecode\ProductLabel\Model\ProductLabel');

            $helper = $this->_objectManager->create('Razecode\ProductLabel\Helper\Data');
            $id = $this->getRequest()->getParam('ProductLabel_id');
            // if ($id) {
            //     $model->load($id);
            //     $uploadedFile = $model->getLabelImage();
            //     if($uploadedFile) {
            //               $imageFile = $helper->uploadedFile('label_image', $uploadedFile);
            //               $model->setFile($imageFile);
            //     }
            // }

            if(isset($data['category_group'])) {
                $data['category_group'] = implode(',', $data['category_group']);
            } else {
                $data['category_group'] = '';
            }
            $model->setData($data);

            try {
                if (!empty($_FILES['label_image']['name'])) {
                  $imageFile = $helper->uploadFile('label_image', $model);  
                }
                
                $model->save();
                if($data['less_days'] > 0) {
                    $curDate = date("Y-m-d h:i:s"); 
                    $from  = date('Y-m-d h:i:s', strtotime($curDate. ' - '.$data['less_days'].' days'));
                
                    $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
                    $collection = $objectManager->create('Magento\Catalog\Model\ResourceModel\Product\Collection')
                    ->addAttributeToSelect('entity_id','created_at')
                    ->addAttributeToFilter('created_at', array('lt' => $from));
                    $productIds = array();
                    foreach ($collection as $product) {
                       $productIds[] = $product['entity_id'];
                    }
                    $this->saveLessDaysProducts($model, $productIds);
                } else {
                    $this->deleteLessDaysProduct($model);
                }

                $this->saveProducts($model, $data);

                $this->messageManager->addSuccess(__('You saved this label.'));
                $this->_objectManager->get('Magento\Backend\Model\Session')->setFormData(false);
                if ($this->getRequest()->getParam('back')) {
                    return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $model->getId(), '_current' => true]);
                }
                return $resultRedirect->setPath('*/*/');
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $this->messageManager->addError($e->getMessage());
            } catch (\RuntimeException $e) {
                $this->messageManager->addError($e->getMessage());
            } catch (\Exception $e) {
                $this->messageManager->addException($e, __('Something went wrong while saving the label.'));
            }

            $this->_getSession()->setFormData($data);
            return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $this->getRequest()->getParam('productlabel_id')]);
        }
        return $resultRedirect->setPath('*/*/');
    }

    public function saveLessDaysProducts($model, $productIds) {
        try {
            $oldProducts = (array) $model->getLessDaysProducts($model);
            $newProducts = (array) $productIds;

            $this->_resources = \Magento\Framework\App\ObjectManager::getInstance()->get('Magento\Framework\App\ResourceConnection');
            $connection = $this->_resources->getConnection();

            $table = $this->_resources->getTableName('razecode_productlabel_product_rel_less_days');
            $insert = array_diff($newProducts, $oldProducts);
            $delete = array_diff($oldProducts, $newProducts);

            if ($delete) {
                $where = ['productlabel_id = ?' => (int)$model->getId(), 'product_id IN (?)' => $delete];
                $connection->delete($table, $where);
            }

            if ($insert) {
                $data = [];
                foreach ($insert as $product_id) {
                    $data[] = ['productlabel_id' => (int)$model->getId(), 'product_id' => (int)$product_id];
                }
                $connection->insertMultiple($table, $data);
            }
        } catch (Exception $e) {
            $this->messageManager->addException($e, __('Something went wrong while saving the label.'));
        }
    }

    public function deleteLessDaysProduct($model) {
        try {
            $delete = (array) $model->getLessDaysProducts($model);
            $this->_resources = \Magento\Framework\App\ObjectManager::getInstance()->get('Magento\Framework\App\ResourceConnection');
            $connection = $this->_resources->getConnection();

            $table = $this->_resources->getTableName('razecode_productlabel_product_rel_less_days');
            if ($delete) {
                $where = ['productlabel_id = ?' => (int)$model->getId(), 'product_id IN (?)' => $delete];
                $connection->delete($table, $where);
            }
        } catch (Exception $e) {
            $this->messageManager->addException($e, __('Something went wrong while saving the label.'));
        }
    }

    public function saveProducts($model, $post) {
        if (isset($post['products'])) {
            $productIds = $this->_jsHelper->decodeGridSerializedInput($post['products']);
            try {
                $oldProducts = (array) $model->getProducts($model);
                $newProducts = (array) $productIds;

                $this->_resources = \Magento\Framework\App\ObjectManager::getInstance()->get('Magento\Framework\App\ResourceConnection');
                $connection = $this->_resources->getConnection();

                $table = $this->_resources->getTableName(\Razecode\ProductLabel\Model\ResourceModel\ProductLabel::TBL_ATT_PRODUCT);
                $insert = array_diff($newProducts, $oldProducts);
                $delete = array_diff($oldProducts, $newProducts);

                if ($delete) {
                    $where = ['productlabel_id = ?' => (int)$model->getId(), 'product_id IN (?)' => $delete];
                    $connection->delete($table, $where);
                }

                if ($insert) {
                    $data = [];
                    foreach ($insert as $product_id) {
                        $data[] = ['productlabel_id' => (int)$model->getId(), 'product_id' => (int)$product_id];
                    }
                    $connection->insertMultiple($table, $data);
                }
            } catch (Exception $e) {
                $this->messageManager->addException($e, __('Something went wrong while saving the label.'));
            }
        }

    }
}
