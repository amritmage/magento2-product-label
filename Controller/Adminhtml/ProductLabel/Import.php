<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResourceConnection;
use Razecode\ProductLabel\Model\Import\LabelCsv;
use Razecode\ProductLabel\Model\Indexer\IndexBuilder;

class Import extends AbstractProductLabel
{
    public const ADMIN_RESOURCE = 'Razecode_ProductLabel::save';

    /**
     * @var LabelCsv
     */
    private $labelImport;

    /**
     * @var IndexBuilder
     */
    private $indexBuilder;

    public function __construct(
        Context $context,
        LabelCsv $labelImport,
        IndexBuilder $indexBuilder
    ) {
        parent::__construct($context);
        $this->labelImport = $labelImport;
        $this->indexBuilder = $indexBuilder;
    }

    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        try {
            if (empty($_FILES['import_file']['tmp_name'])) {
                throw new \RuntimeException(__('Please choose a CSV file to import.'));
            }

            $count = $this->labelImport->importFromFile($_FILES['import_file']['tmp_name']);
            $this->indexBuilder->reindexFull();
            $this->messageManager->addSuccessMessage(__('Imported %1 label(s).', $count));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $resultRedirect->setPath('*/*/');
    }
}
