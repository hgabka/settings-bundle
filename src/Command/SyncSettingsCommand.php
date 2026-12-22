<?php

namespace Hgabka\SettingsBundle\Command;

use Hgabka\SettingsBundle\Group\SettingGroupSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

use function count;

#[AsCommand(name: 'hgabka:settings:sync', description: 'Creates the settings of the setting groups that are not in the database yet')]
final readonly class SyncSettingsCommand
{
    public function __construct(private SettingGroupSynchronizer $synchronizer)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option(description: 'Only shows what would be created')] bool $dryRun = false): int
    {
        $result = $this->synchronizer->sync($dryRun);

        foreach ($result['mismatched'] as $name => $types) {
            $io->warning(sprintf('The type of "%s" in the database is %s.', $name, $types));
        }

        if (!$result['created']) {
            $io->success('Every setting of the groups is in the database.');

            return Command::SUCCESS;
        }

        $io->listing($result['created']);
        $io->success(sprintf($dryRun ? '%d setting(s) would be created.' : '%d setting(s) created.', count($result['created'])));

        return Command::SUCCESS;
    }
}
