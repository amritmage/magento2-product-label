<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Razecode\ProductLabel\Helper\Data as Helper;
use Razecode\ProductLabel\Model\Indexer\IndexBuilder;
use Razecode\ProductLabel\Model\ProductLabelFactory;
use Razecode\ProductLabel\Model\Rule\LabelRuleFactory;

class Save extends AbstractProductLabel
{
    public const ADMIN_RESOURCE = 'Razecode_ProductLabel::save';

    private $jsHelper;
    private $modelLabelsFactory;
    private $helper;
    private $resourceConnection;
    private $productCollectionFactory;
    private $indexBuilder;
    private $labelRuleFactory;

    public function __construct(
        Context $context,
        \Magento\Backend\Helper\Js $jsHelper,
        ProductLabelFactory $modelLabelsFactory,
        Helper $helper,
        ResourceConnection $resourceConnection,
        ProductCollectionFactory $productCollectionFactory,
        IndexBuilder $indexBuilder,
        LabelRuleFactory $labelRuleFactory
    ) {
        $this->jsHelper = $jsHelper;
        $this->modelLabelsFactory = $modelLabelsFactory;
        $this->helper = $helper;
        $this->resourceConnection = $resourceConnection;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->indexBuilder = $indexBuilder;
        $this->labelRuleFactory = $labelRuleFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $data = $this->getRequest()->getPostValue();
        $resultRedirect = $this->resultRedirectFactory->create();

        if (!$data) {
            return $resultRedirect->setPath('*/*/');
        }

        $id = (int)$this->getRequest()->getParam('productlabel_id');
        $model = $this->modelLabelsFactory->create();

        if ($id) {
            $model->load($id);
            if (!$model->getId()) {
                $this->messageManager->addErrorMessage(__('This label no longer exists.'));
                return $resultRedirect->setPath('*/*/');
            }
        }

        $data = $this->normalizeArrayFields($data);

        if (isset($data['conditions'])) {
            $rule = $this->labelRuleFactory->create();
            $rule->loadPost(['conditions' => $data['conditions']]);
            $data['conditions_serialized'] = $rule->getConditionsSerialized();
            unset($data['conditions']);
        }

        if (empty($data['label_type'])) {
            $data['label_type'] = 'image';
        }

        $model->setData($data);

        try {
            if (!empty($_FILES['label_image']['name'])) {
                $this->helper->uploadFile('label_image', $model);
            }

            $model->save();

            $lessDays = isset($data['less_days']) ? (int)$data['less_days'] : 0;
            if ($lessDays > 0) {
                $from = date('Y-m-d H:i:s', strtotime('-' . $lessDays . ' days'));
                $collection = $this->productCollectionFactory->create();
                $collection->addAttributeToSelect(['entity_id', 'created_at']);
                $collection->addAttributeToFilter('created_at', ['lt' => $from]);
                $productIds = [];
                foreach ($collection as $product) {
                    $productIds[] = (int)$product->getId();
                }
                $this->saveLessDaysProducts($model, $productIds);
            } else {
                $this->deleteLessDaysProduct($model);
            }

            $this->saveProducts($model, $data);
            $this->indexBuilder->reindexByLabelId((int)$model->getId());

            $this->messageManager->addSuccessMessage(__('You saved this label.'));
            $this->_getSession()->setFormData(false);

            if ($this->getRequest()->getParam('back')) {
                return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $model->getId(), '_current' => true]);
            }
            return $resultRedirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\RuntimeException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the label.'));
        }

        $this->_getSession()->setFormData($data);
        return $resultRedirect->setPath('*/*/edit', ['productlabel_id' => $this->getRequest()->getParam('productlabel_id')]);
    }

    private function normalizeArrayFields(array $data): array
    {
        if (isset($data['category_group'])) {
            $data['category_group'] = is_array($data['category_group'])
                ? implode(',', $data['category_group']) : (string)$data['category_group'];
        } else {
            $data['category_group'] = '';
        }

        if (isset($data['store_ids'])) {
            $data['store_ids'] = is_array($data['store_ids'])
                ? implode(',', $data['store_ids']) : (string)$data['store_ids'];
        } else {
            $data['store_ids'] = '';
        }

        if (isset($data['customer_group_ids'])) {
            $data['customer_group_ids'] = is_array($data['customer_group_ids'])
                ? implode(',', $data['customer_group_ids']) : (string)$data['customer_group_ids'];
        } else {
            $data['customer_group_ids'] = '';
        }

        return $data;
    }

    private function saveLessDaysProducts($model, array $productIds): void
    {
        $oldProducts = (array)$model->getLessDaysProducts($model);
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName('razecode_productlabel_product_rel_less_days');
        $insert = array_diff($productIds, $oldProducts);
        $delete = array_diff($oldProducts, $productIds);

        if ($delete) {
            $connection->delete($table, ['productlabel_id = ?' => (int)$model->getId(), 'product_id IN (?)' => $delete]);
        }
        if ($insert) {
            $rows = [];
            foreach ($insert as $productId) {
                $rows[] = ['productlabel_id' => (int)$model->getId(), 'product_id' => (int)$productId];
            }
            $connection->insertMultiple($table, $rows);
        }
    }

    private function deleteLessDaysProduct($model): void
    {
        $this->resourceConnection->getConnection()->delete(
            $this->resourceConnection->getTableName('razecode_productlabel_product_rel_less_days'),
            ['productlabel_id = ?' => (int)$model->getId()]
        );
    }

    private function saveProducts($model, array $post): void
    {
        if (!isset($post['products'])) {
            return;
        }
        $productIds = $this->jsHelper->decodeGridSerializedInput($post['products']);
        $oldProducts = (array)$model->getProducts($model);
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(
            \Razecode\ProductLabel\Model\ResourceModel\ProductLabel::TBL_ATT_PRODUCT
        );
        $insert = array_diff($productIds, $oldProducts);
        $delete = array_diff($oldProducts, $productIds);

        if ($delete) {
            $connection->delete($table, ['productlabel_id = ?' => (int)$model->getId(), 'product_id IN (?)' => $delete]);
        }
        if ($insert) {
            $rows = [];
            foreach ($insert as $productId) {
                $rows[] = ['productlabel_id' => (int)$model->getId(), 'product_id' => (int)$productId];
            }
            $connection->insertMultiple($table, $rows);
        }
    }
}
