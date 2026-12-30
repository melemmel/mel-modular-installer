<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\Exceptions\InvalidModuleNameException;
use Mel\ModularInstaller\Exceptions\ModuleAlreadyExistsException;
use Mel\ModularInstaller\ModuleManager;

class MakeModuleCommand extends Command
{
    protected $signature = 'mel:module
                            {name : The module name (for example, orders or user-management; folder is always lowercase)}
                            {--description= : A short description for the module manifest}';

    protected $description = 'Generate a new application module following Laravel conventions';

    public function handle(ModuleManager $manager): int
    {
        $name = (string) $this->argument('name');
        $description = $this->option('description');
        $description = is_string($description) && trim($description) !== '' ? $description : null;

        try {
            $module = $manager->create($name, $description);
        } catch (InvalidModuleNameException|ModuleAlreadyExistsException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$module->name}] generated at [{$module->path}].");

        return self::SUCCESS;
    }
}
