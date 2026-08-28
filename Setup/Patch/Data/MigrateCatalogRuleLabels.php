<?php

declare(strict_types=1);

namespace Razecode\ProductLabel\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Razecode\ProductLabel\Model\CatalogRule\LegacyPromotionRuleCleanup;

class MigrateCatalogRuleLabels implements DataPatchInterface
{
    private LegacyPromotionRuleCleanup $cleanup;

    public function __construct(LegacyPromotionRuleCleanup $cleanup)
    {
        $this->cleanup = $cleanup;
    }

    public function apply()
    {
        $this->cleanup->migrate();
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
