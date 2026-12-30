<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Mel\ModularInstaller\Exceptions\ModuleAlreadyExistsException;
use Mel\ModularInstaller\ModuleManager;

class InstallCommand extends Command
{
    protected $signature = 'mel:install
                            {--force : Overwrite any existing configuration file or sample modules}
                            {--with-samples : Also install the sample users and rbac modules}';

    protected $description = 'Initialize the modular architecture in the Laravel application';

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

        if ($this->option('with-samples')) {
            foreach (['rbac', 'users'] as $sample) {
                try {
                    $module = $manager->installSample($sample, $force);
                    $this->components->info("Installed sample module [{$module->slug()}] at [{$module->path}].");
                } catch (ModuleAlreadyExistsException $exception) {
                    $this->components->warn($exception->getMessage());
                }
            }
        }

        $this->components->info('Mel Modular Installer initialized successfully.');

        return self::SUCCESS;
    }
}
