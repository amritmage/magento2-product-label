<?php

namespace Razecode\ProductLabel\Model\Analytics;

use Magento\Framework\App\ResourceConnection;

class Tracker
{
    public const EVENT_IMPRESSION = 'impression';
    public const EVENT_CLICK = 'click';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    public function __construct(ResourceConnection $resourceConnection)
    {
        $this->resourceConnection = $resourceConnection;
    }

    public function track(int $labelId, int $productId, int $storeId, string $eventType): void
    {
        if (!in_array($eventType, [self::EVENT_IMPRESSION, self::EVENT_CLICK], true)) {
            return;
        }

        $this->resourceConnection->getConnection()->insert(
            $this->resourceConnection->getTableName('razecode_productlabel_analytics'),
            [
                'productlabel_id' => $labelId,
                'product_id' => $productId,
                'store_id' => $storeId,
                'event_type' => $eventType,
            ]
        );
    }

    /**
     * @return array
     */
    public function getSummaryByLabel(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                ['a' => $this->resourceConnection->getTableName('razecode_productlabel_analytics')],
                [
                    'productlabel_id',
                    'impressions' => "SUM(CASE WHEN event_type = 'impression' THEN 1 ELSE 0 END)",
                    'clicks' => "SUM(CASE WHEN event_type = 'click' THEN 1 ELSE 0 END)",
                ]
            )
            ->joinLeft(
                ['l' => $this->resourceConnection->getTableName('razecode_productlabel')],
                'a.productlabel_id = l.productlabel_id',
                ['productlabel_name']
            )
            ->group('a.productlabel_id');

        return $connection->fetchAll($select);
    }
}
