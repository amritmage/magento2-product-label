<?php

declare(strict_types=1);

namespace Razecode\ProductLabel\Model\CatalogRule;

use Magento\Framework\App\ResourceConnection;

class LegacyPromotionRuleCleanup
{
    private ResourceConnection $resourceConnection;
    private LabelRepository $labelRepository;

    public function __construct(
        ResourceConnection $resourceConnection,
        LabelRepository $labelRepository
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->labelRepository = $labelRepository;
    }

    public function columnExists(): bool
    {
        return $this->resourceConnection->getConnection()->tableColumnExists(
            $this->resourceConnection->getTableName('catalogrule'),
            'promotion_rule'
        );
    }

    public function migrate(): int
    {
        if (!$this->columnExists()) {
            return 0;
        }

        $connection = $this->resourceConnection->getConnection();
        $catalogRuleTable = $this->resourceConnection->getTableName('catalogrule');

        $select = $connection->select()
            ->from($catalogRuleTable, ['rule_id', 'promotion_rule'])
            ->where('promotion_rule IS NOT NULL')
            ->where("promotion_rule != ''");

        $migrated = 0;
        foreach ($connection->fetchAll($select) as $row) {
            $labelIds = array_filter(array_map('intval', explode(',', (string)$row['promotion_rule'])));
            if ($labelIds) {
                $this->labelRepository->saveRuleLabels((int)$row['rule_id'], $labelIds);
                $migrated++;
            }
        }

        return $migrated;
    }

    public function dropColumn(): bool
    {
        if (!$this->columnExists()) {
            return false;
        }

        $this->resourceConnection->getConnection()->dropColumn(
            $this->resourceConnection->getTableName('catalogrule'),
            'promotion_rule'
        );

        return true;
    }

    /**
     * @return array{migrated: int, dropped: bool}
     */
    public function migrateAndDrop(): array
    {
        $migrated = $this->migrate();
        $dropped = $this->dropColumn();

        return ['migrated' => $migrated, 'dropped' => $dropped];
    }
}
