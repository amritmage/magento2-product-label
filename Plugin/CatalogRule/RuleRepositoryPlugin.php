<?php

namespace Razecode\ProductLabel\Plugin\CatalogRule;

use Magento\CatalogRule\Api\CatalogRuleRepositoryInterface;
use Magento\CatalogRule\Api\Data\RuleInterface;
use Magento\Framework\App\RequestInterface;
use Razecode\ProductLabel\Model\CatalogRule\LabelRepository;
use Razecode\ProductLabel\Model\Indexer\IndexBuilder;

class RuleRepositoryPlugin
{
    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var LabelRepository
     */
    private $labelRepository;

    /**
     * @var IndexBuilder
     */
    private $indexBuilder;

    public function __construct(
        RequestInterface $request,
        LabelRepository $labelRepository,
        IndexBuilder $indexBuilder
    ) {
        $this->request = $request;
        $this->labelRepository = $labelRepository;
        $this->indexBuilder = $indexBuilder;
    }

    /**
     * @param CatalogRuleRepositoryInterface $subject
     * @param RuleInterface $result
     * @return RuleInterface
     */
    public function afterSave(CatalogRuleRepositoryInterface $subject, RuleInterface $result)
    {
        $post = $this->request->getPostValue();
        if (!is_array($post) || !array_key_exists('promotion_rule', $post)) {
            return $result;
        }

        $labelIds = $post['promotion_rule'];
        if (!is_array($labelIds)) {
            $labelIds = $labelIds !== '' ? explode(',', (string)$labelIds) : [];
        }

        $this->labelRepository->saveRuleLabels((int)$result->getRuleId(), $labelIds);

        foreach ($labelIds as $labelId) {
            if ((int)$labelId > 0) {
                $this->indexBuilder->reindexByLabelId((int)$labelId);
            }
        }

        return $result;
    }
}
