<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\Exceptions\InvalidManifestException;
use Mel\ModularInstaller\Exceptions\ModuleNotFoundException;
use Mel\ModularInstaller\ModuleManager;

class DisableModuleCommand extends Command
{
    protected $signature = 'mel:module:disable {name : The name of the module to disable}';

    protected $description = 'Disable a discovered module';

    public function handle(ModuleManager $manager): int
    {
        $name = (string) $this->argument('name');
        $existing = $manager->find($name);

        if ($existing !== null && ! $existing->enabled) {
            $this->components->info("Module [{$existing->name}] is already disabled.");

            return self::SUCCESS;
        }

        try {
            $module = $manager->disable($name);
        } catch (ModuleNotFoundException|InvalidManifestException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$module->name}] disabled.");

        return self::SUCCESS;
    }
}
