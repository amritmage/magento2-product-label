<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Response\Http\FileFactory;
use Razecode\ProductLabel\Model\Export\LabelCsv;

class Export extends AbstractProductLabel
{
    /**
     * @var FileFactory
     */
    private $fileFactory;

    /**
     * @var LabelCsv
     */
    private $labelExport;

    public function __construct(
        Context $context,
        FileFactory $fileFactory,
        LabelCsv $labelExport
    ) {
        parent::__construct($context);
        $this->fileFactory = $fileFactory;
        $this->labelExport = $labelExport;
    }

    public function execute()
    {
        $content = $this->labelExport->export();
        return $this->fileFactory->create(
            'razecode_productlabels.csv',
            ['type' => 'string', 'value' => $content, 'rm' => true],
            \Magento\Framework\App\Filesystem\DirectoryList::VAR_DIR
        );
    }
}
