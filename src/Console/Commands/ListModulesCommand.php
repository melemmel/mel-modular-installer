<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\ModuleManager;

class ListModulesCommand extends Command
{
    protected $signature = 'mel:module:list';

    protected $description = 'List all discovered application modules';

    public function handle(ModuleManager $manager): int
    {
        $modules = $manager->discover();
        $errors = $manager->errors();

        if ($modules === [] && $errors === []) {
            $this->components->info('No modules found.');

            return self::SUCCESS;
        }

        if ($modules !== []) {
            $rows = [];

            foreach ($modules as $module) {
                $rows[] = [
                    $module->name,
                    $module->slug(),
                    $module->version,
                    $module->enabled ? 'Enabled' : 'Disabled',
                    $module->provider,
                    $module->description,
                ];
            }

            $this->table(
                ['Name', 'Folder', 'Version', 'Status', 'Provider', 'Description'],
                $rows
            );
        }

        foreach ($errors as $folder => $message) {
            $this->components->warn("Skipped malformed module [{$folder}]: {$message}");
        }

        return self::SUCCESS;
    }
}
