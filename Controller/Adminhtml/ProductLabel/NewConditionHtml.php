<?php

namespace Razecode\ProductLabel\Controller\Adminhtml\ProductLabel;

use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\RawFactory;
use Razecode\ProductLabel\Model\Rule\Condition\CombineFactory;
use Razecode\ProductLabel\Model\Rule\LabelRuleFactory;

class NewConditionHtml extends AbstractProductLabel
{
    /**
     * @var RawFactory
     */
    private $resultRawFactory;

    /**
     * @var LabelRuleFactory
     */
    private $labelRuleFactory;

    /**
     * @var CombineFactory
     */
    private $combineFactory;

    public function __construct(
        Context $context,
        RawFactory $resultRawFactory,
        LabelRuleFactory $labelRuleFactory,
        CombineFactory $combineFactory
    ) {
        parent::__construct($context);
        $this->resultRawFactory = $resultRawFactory;
        $this->labelRuleFactory = $labelRuleFactory;
        $this->combineFactory = $combineFactory;
    }

    public function execute()
    {
        $id = $this->getRequest()->getParam('id');
        $formName = $this->getRequest()->getParam('form_namespace', 'productlabel_form');
        $type = explode('|', str_replace('-', '/', (string)$this->getRequest()->getParam('type')));

        $rule = $this->labelRuleFactory->create();
        $conditions = $rule->getConditionsInstance();
        $conditions->setJsFormObject('label_conditions_fieldset');
        $conditions->setFormName($formName);

        if ($type[0] === 'Razecode/ProductLabel/Model/Rule/Condition/Combine') {
            $condition = $conditions;
        } else {
            $condition = $this->combineFactory->create();
            $condition->setType($type[0]);
        }

        $condition->setId($id);
        $condition->setRule($rule);
        $condition->setPrefix('conditions');
        $condition->setFormName($formName);

        if (!empty($type[1])) {
            $condition->setAttribute($type[1]);
        }

        if ($condition instanceof \Razecode\ProductLabel\Model\Rule\Condition\Combine) {
            $condition->setNewChildSelectOptions($conditions->getNewChildSelectOptions());
        }

        $html = $condition->asHtmlRecursive();
        return $this->resultRawFactory->create()->setContents($html);
    }
}
