<?php

declare(strict_types=1);

namespace Razecode\ProductLabel\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Razecode\ProductLabel\Model\CatalogRule\LegacyPromotionRuleCleanup;

class DropLegacyPromotionRuleColumn implements DataPatchInterface
{
    private LegacyPromotionRuleCleanup $cleanup;

    public function __construct(LegacyPromotionRuleCleanup $cleanup)
    {
        $this->cleanup = $cleanup;
    }

    public function apply()
    {
        $this->cleanup->dropColumn();
        return $this;
    }

    public static function getDependencies(): array
    {
        return [MigrateCatalogRuleLabels::class];
    }

    public function getAliases(): array
    {
        return [];
    }
}
