<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Mel\ModularInstaller\Exceptions\ModuleAlreadyExistsException;
use Mel\ModularInstaller\ModuleManager;

class InstallCommand extends Command
{
    protected $signature = 'mel:install
                            {--force : Overwrite any existing configuration, dashboard assets, skills, or sample modules}
                            {--with-samples : Install Auth, Rbac, Users sample modules and the Mel Bootstrap Admin Dashboard}
                            {--with-admin : Install the ready-made Mel Bootstrap Admin Dashboard theme and components}
                            {--without-skills : Skip installing AI agent skills into .agents/skills}';

    protected $description = 'Initialize the modular architecture, agent skills, and optional starter modules';

    public function handle(ModuleManager $manager, Filesystem $files): int
    {
        $modulesPath = $manager->modulesPath();

        if (! $files->isDirectory($modulesPath)) {
            $files->ensureDirectoryExists($modulesPath);
            $this->components->info("Created modules directory at [{$modulesPath}].");
        } else {
            $this->components->info("Modules directory already exists at [{$modulesPath}].");
        }

        $configPath = config_path('modular.php');
        $force = (bool) $this->option('force');

        if (! $files->isFile($configPath) || $force) {
            $exitCode = $this->call('vendor:publish', [
                '--tag' => 'modular-config',
                '--force' => $force,
            ]);

            if ($exitCode !== self::SUCCESS) {
                $this->components->error('Failed to publish package configuration.');

                return self::FAILURE;
            }
        } else {
            $this->components->info("Configuration file already exists at [{$configPath}].");
        }

        if (! $this->option('without-skills')) {
            $installedSkills = $manager->installSkills($force);
            if ($installedSkills !== []) {
                $this->components->info(sprintf(
                    'Installed %d AI agent skill(s) into [%s].',
                    count($installedSkills),
                    $manager->skillsPath()
                ));
            }
        }

        if ($this->option('with-admin') || $this->option('with-samples')) {
            $adminFiles = $manager->installAdminDashboard($force);
            $this->components->info(sprintf(
                'Installed Mel Bootstrap Admin Dashboard (%d file(s)).',
                count($adminFiles)
            ));
        }

        if ($this->option('with-samples')) {
            foreach (['auth', 'rbac', 'users'] as $sample) {
                try {
                    $module = $manager->installSample($sample, $force);
                    $this->components->info("Installed sample module [{$module->name}] at [{$module->path}].");
                } catch (ModuleAlreadyExistsException $exception) {
                    $this->components->warn($exception->getMessage());
                }
            }
        }

        $this->components->info('Mel Modular Installer initialized successfully.');

        return self::SUCCESS;
    }
}
