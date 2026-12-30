<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\Exceptions\InvalidModuleNameException;
use Mel\ModularInstaller\Exceptions\ModuleAlreadyExistsException;
use Mel\ModularInstaller\Exceptions\ModuleNotFoundException;
use Mel\ModularInstaller\ModuleManager;

class InstallSampleCommand extends Command
{
    protected $signature = 'mel:sample
                            {preset? : Sample module preset to install (auth, rbac, users). Omit or use --all to install all samples}
                            {--all : Install all built-in sample modules (Auth, Rbac, Users) and the Mel Bootstrap Admin Dashboard}
                            {--force : Overwrite existing sample module directories and dashboard assets}';

    protected $description = 'Install built-in sample modules (Auth, Rbac, Users) with the Mel Bootstrap Admin Dashboard';

    public function handle(ModuleManager $manager): int
    {
        $preset = $this->argument('preset');
        $force = (bool) $this->option('force');

        $targets = ($this->option('all') || ! is_string($preset) || trim($preset) === '')
            ? ['auth', 'rbac', 'users']
            : [$preset];

        $manager->installAdminDashboard($force);

        foreach ($targets as $target) {
            try {
                $module = $manager->installSample($target, $force);
            } catch (InvalidModuleNameException|ModuleAlreadyExistsException|ModuleNotFoundException $exception) {
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }

            $this->components->info("Installed sample module [{$module->name}] at [{$module->path}].");
        }

        $this->components->info('Run `php artisan migrate` and `php artisan mel:module:seed` to set up tables and seed data.');

        return self::SUCCESS;
    }
}
