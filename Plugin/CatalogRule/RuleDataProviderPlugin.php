<?php

namespace Razecode\ProductLabel\Plugin\CatalogRule;

use Magento\CatalogRule\Model\Rule\DataProvider;
use Razecode\ProductLabel\Model\CatalogRule\LabelRepository;

class RuleDataProviderPlugin
{
    /**
     * @var LabelRepository
     */
    private $labelRepository;

    public function __construct(LabelRepository $labelRepository)
    {
        $this->labelRepository = $labelRepository;
    }

    /**
     * @param DataProvider $subject
     * @param array|null $result
     * @return array|null
     */
    public function afterGetData(DataProvider $subject, $result)
    {
        if (!is_array($result)) {
            return $result;
        }

        foreach ($result as $ruleId => &$ruleData) {
            if (!is_numeric($ruleId)) {
                continue;
            }
            $ruleData['promotion_rule'] = $this->labelRepository->getLabelIdsByRuleId((int)$ruleId);
        }

        return $result;
    }
}
