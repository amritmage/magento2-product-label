<?php

declare(strict_types=1);

namespace Razecode\ProductLabel\Console\Command;

use Razecode\ProductLabel\Model\CatalogRule\LegacyPromotionRuleCleanup;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class DropLegacyPromotionRuleColumnCommand extends Command
{
    private const NAME = 'razecode:productlabel:drop-legacy-promotion-rule';

    private LegacyPromotionRuleCleanup $cleanup;

    public function __construct(LegacyPromotionRuleCleanup $cleanup, string $name = null)
    {
        $this->cleanup = $cleanup;
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setName(self::NAME);
        $this->setDescription('Drop legacy catalogrule.promotion_rule column if it still exists');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->cleanup->columnExists()) {
            $output->writeln('<info>Column catalogrule.promotion_rule does not exist — already clean.</info>');
            return Command::SUCCESS;
        }

        $this->cleanup->dropColumn();
        $output->writeln('<info>Dropped catalogrule.promotion_rule column.</info>');

        return Command::SUCCESS;
    }
}
