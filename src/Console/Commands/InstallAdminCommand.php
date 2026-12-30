<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\ModuleManager;

class InstallAdminCommand extends Command
{
    protected $signature = 'mel:admin {--force : Overwrite existing Mel Bootstrap Admin Dashboard assets and components}';

    protected $description = 'Install the ready-made Mel Bootstrap Admin Dashboard theme, layout, and all Bootstrap components';

    public function handle(ModuleManager $manager): int
    {
        $files = $manager->installAdminDashboard((bool) $this->option('force'));

        $this->components->info(sprintf(
            'Mel Bootstrap Admin Dashboard installed (%d file(s) written to resources/).',
            count($files)
        ));

        return self::SUCCESS;
    }
}
