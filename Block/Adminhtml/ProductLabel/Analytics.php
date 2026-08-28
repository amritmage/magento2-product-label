<?php

namespace Razecode\ProductLabel\Block\Adminhtml\ProductLabel;

use Razecode\ProductLabel\Model\Analytics\Tracker;

class Analytics extends \Magento\Backend\Block\Template
{
    protected $_template = 'Razecode_ProductLabel::productlabel/analytics.phtml';

    /**
     * @var Tracker
     */
    private $tracker;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        Tracker $tracker,
        array $data = []
    ) {
        $this->tracker = $tracker;
        parent::__construct($context, $data);
    }

    public function getSummaryRows()
    {
        return $this->tracker->getSummaryByLabel();
    }
}
