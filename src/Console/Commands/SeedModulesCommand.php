<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\ModuleManager;

class SeedModulesCommand extends Command
{
    protected $signature = 'mel:module:seed
                            {name? : Optional module name or slug to seed. Omit to seed all enabled modules}
                            {--force : Force the operation to run when in production}';

    protected $description = 'Run idempotent module seeders without conflicting with DatabaseSeeder';

    public function handle(ModuleManager $manager): int
    {
        $name = $this->argument('name');
        $force = (bool) $this->option('force');

        if ($this->laravel->environment('production') && ! $force) {
            $this->components->error('Refusing to run module seeders in production without the --force option.');

            return self::FAILURE;
        }

        if (is_string($name) && trim($name) !== '') {
            $module = $manager->find($name);

            if ($module === null) {
                $this->components->error("Module [{$name}] was not found.");

                return self::FAILURE;
            }

            $targets = [$module];
        } else {
            $targets = array_values($manager->enabled());
        }

        $seededCount = 0;

        foreach ($targets as $module) {
            $seederClass = $manager->seederClassFor($module);

            if ($seederClass === null) {
                continue;
            }

            $args = ['--class' => $seederClass];
            if ($force) {
                $args['--force'] = true;
            }

            $exitCode = $this->call('db:seed', $args);

            if ($exitCode !== self::SUCCESS) {
                $this->components->error("Seeder [{$seederClass}] failed.");

                return self::FAILURE;
            }

            $this->components->info("Seeded module [{$module->slug()}] via [{$seederClass}].");
            $seededCount++;
        }

        if ($seededCount === 0) {
            $this->components->info('No module seeders found to run.');
        }

        return self::SUCCESS;
    }
}
