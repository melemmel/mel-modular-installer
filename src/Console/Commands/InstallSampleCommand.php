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
                            {preset? : Sample module preset to install (users, rbac). Omit or use --all to install all samples}
                            {--all : Install all built-in sample modules (rbac and users)}
                            {--force : Overwrite an existing sample module directory}';

    protected $description = 'Install built-in sample modules (users management and role-based access control)';

    public function handle(ModuleManager $manager): int
    {
        $preset = $this->argument('preset');
        $force = (bool) $this->option('force');

        $targets = ($this->option('all') || ! is_string($preset) || trim($preset) === '')
            ? ['rbac', 'users']
            : [$preset];

        foreach ($targets as $target) {
            try {
                $module = $manager->installSample($target, $force);
            } catch (InvalidModuleNameException|ModuleAlreadyExistsException|ModuleNotFoundException $exception) {
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }

            $this->components->info("Installed sample module [{$module->name}] ({$module->slug()}) at [{$module->path}].");
        }

        $this->components->info('Run `php artisan migrate` and `php artisan mel:module:seed` to set up module tables and seed data.');

        return self::SUCCESS;
    }
}
