<?php

namespace Razecode\ProductLabel\Model\CatalogRule;

use Magento\Framework\App\ResourceConnection;

class LabelRepository
{
    private const TABLE = 'razecode_productlabel_catalogrule_rel';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    public function __construct(ResourceConnection $resourceConnection)
    {
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * @param int $ruleId
     * @return int[]
     */
    public function getLabelIdsByRuleId(int $ruleId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName(self::TABLE), ['productlabel_id'])
            ->where('rule_id = ?', $ruleId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * @param int $ruleId
     * @param int[] $labelIds
     */
    public function saveRuleLabels(int $ruleId, array $labelIds): void
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);

        $connection->delete($table, ['rule_id = ?' => $ruleId]);

        $labelIds = array_unique(array_filter(array_map('intval', $labelIds)));
        if (!$labelIds) {
            return;
        }

        $rows = [];
        foreach ($labelIds as $labelId) {
            $rows[] = ['rule_id' => $ruleId, 'productlabel_id' => $labelId];
        }
        $connection->insertMultiple($table, $rows);
    }

    /**
     * @param int $labelId
     * @return int[]
     */
    public function getProductIdsByLabelId(int $labelId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(['rel' => $this->resourceConnection->getTableName(self::TABLE)], [])
            ->join(
                ['cr' => $this->resourceConnection->getTableName('catalogrule')],
                'rel.rule_id = cr.rule_id',
                []
            )
            ->join(
                ['crp' => $this->resourceConnection->getTableName('catalogrule_product')],
                'cr.rule_id = crp.rule_id',
                ['product_id']
            )
            ->where('rel.productlabel_id = ?', $labelId)
            ->where('cr.is_active = ?', 1);

        return array_map('intval', $connection->fetchCol($select));
    }
}
