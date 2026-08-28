<?php

declare(strict_types=1);

namespace Razecode\ProductLabel\Console\Command;

use Razecode\ProductLabel\Model\CatalogRule\LegacyPromotionRuleCleanup;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class MigrateCatalogRuleLabelsCommand extends Command
{
    private const NAME = 'razecode:productlabel:migrate-catalog-rules';

    private LegacyPromotionRuleCleanup $cleanup;

    public function __construct(LegacyPromotionRuleCleanup $cleanup, string $name = null)
    {
        $this->cleanup = $cleanup;
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setName(self::NAME);
        $this->setDescription(
            'Migrate legacy catalogrule.promotion_rule to razecode_productlabel_catalogrule_rel and drop the column'
        );
        $this->addOption(
            'no-drop',
            null,
            InputOption::VALUE_NONE,
            'Migrate data only; do not drop catalogrule.promotion_rule'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->cleanup->columnExists()) {
            $output->writeln('<info>Legacy promotion_rule column not found — nothing to do.</info>');
            return Command::SUCCESS;
        }

        $migrated = $this->cleanup->migrate();
        $output->writeln(sprintf('<info>Migrated %d catalog rule(s).</info>', $migrated));

        if ($input->getOption('no-drop')) {
            $output->writeln('<comment>Skipped column drop (--no-drop).</comment>');
            return Command::SUCCESS;
        }

        if ($this->cleanup->dropColumn()) {
            $output->writeln('<info>Dropped legacy catalogrule.promotion_rule column.</info>');
        }

        return Command::SUCCESS;
    }
}
