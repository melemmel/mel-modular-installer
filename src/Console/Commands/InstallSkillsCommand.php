<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\ModuleManager;

class InstallSkillsCommand extends Command
{
    protected $signature = 'mel:skills {--force : Overwrite existing AI agent skill directories}';

    protected $description = 'Install Laravel Modular Monolith, Mel Bootstrap Admin, and Bootstrap AI agent skills';

    public function handle(ModuleManager $manager): int
    {
        $skills = $manager->installSkills((bool) $this->option('force'));

        if ($skills === []) {
            $this->components->info('All AI agent skills are already installed (use --force to refresh).');

            return self::SUCCESS;
        }

        $this->components->info(sprintf(
            'Installed %d AI agent skill(s) into [%s]: %s',
            count($skills),
            $manager->skillsPath(),
            implode(', ', $skills)
        ));

        return self::SUCCESS;
    }
}
