<?php

namespace Razecode\ProductLabel\Model\Rule;

use Magento\Catalog\Model\Product;
use Magento\Framework\Model\AbstractModel;
use Magento\Rule\Model\AbstractModel as RuleAbstractModel;
use Razecode\ProductLabel\Model\Rule\Condition\CombineFactory;

class LabelRule extends RuleAbstractModel
{
    /**
     * @var CombineFactory
     */
    private $combineFactory;

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $localeDate,
        CombineFactory $combineFactory,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->combineFactory = $combineFactory;
        parent::__construct($context, $registry, $formFactory, $localeDate, $resource, $resourceCollection, $data);
    }

    public function getConditionsInstance()
    {
        return $this->combineFactory->create();
    }

    public function getActionsInstance()
    {
        return $this->combineFactory->create();
    }

    public function validateProduct(Product $product): bool
    {
        if (!$this->getConditions()) {
            return true;
        }

        return (bool)$this->getConditions()->validate($product);
    }

    public function loadFromLabel(AbstractModel $label): self
    {
        $this->setConditions([]);
        $this->setConditionsSerialized((string)$label->getData('conditions_serialized'));
        $this->getConditions()->setJsFormObject('label_conditions_fieldset');
        return $this;
    }
}
