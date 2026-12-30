<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\Exceptions\InvalidManifestException;
use Mel\ModularInstaller\Exceptions\ModuleNotFoundException;
use Mel\ModularInstaller\ModuleManager;

class EnableModuleCommand extends Command
{
    protected $signature = 'mel:module:enable {name : The name of the module to enable}';

    protected $description = 'Enable a discovered module';

    public function handle(ModuleManager $manager): int
    {
        $name = (string) $this->argument('name');
        $existing = $manager->find($name);

        if ($existing !== null && $existing->enabled) {
            $this->components->info("Module [{$existing->name}] is already enabled.");

            return self::SUCCESS;
        }

        try {
            $module = $manager->enable($name);
        } catch (ModuleNotFoundException|InvalidManifestException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$module->name}] enabled.");

        return self::SUCCESS;
    }
}
