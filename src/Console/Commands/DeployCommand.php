<?php

namespace Mel\ModularInstaller\Console\Commands;

use Illuminate\Console\Command;
use Mel\ModularInstaller\ModuleManager;
use Throwable;

class DeployCommand extends Command
{
    protected $signature = 'mel:deploy
                            {--migrate : Run database migrations during deployment preparation}
                            {--force : Force the operation to run when in production}';

    protected $description = 'Prepare the modular Laravel application for deployment';

    public function handle(ModuleManager $manager): int
    {
        $shouldMigrate = (bool) $this->option('migrate');
        $force = (bool) $this->option('force');

        if ($shouldMigrate && $this->laravel->environment('production') && ! $force) {
            $this->components->error('Refusing to run migrations in production without the --force option.');

            return self::FAILURE;
        }

        $modules = $manager->discover();
        $errors = $manager->errors();

        if ($errors !== []) {
            foreach ($errors as $folder => $message) {
                $this->components->error("Invalid module [{$folder}]: {$message}");
            }

            return self::FAILURE;
        }

        $enabledCount = count(array_filter($modules, static fn ($module): bool => $module->enabled));
        $this->components->info(sprintf(
            'Validated %d module(s) (%d enabled).',
            count($modules),
            $enabledCount
        ));

        $steps = [
            ['optimize:clear', []],
        ];

        if ($shouldMigrate) {
            $migrateArgs = $force ? ['--force' => true] : [];
            $steps[] = ['migrate', $migrateArgs];
        }

        $steps[] = ['optimize', []];

        foreach ($steps as [$command, $arguments]) {
            if (! $this->runStep($command, $arguments)) {
                return self::FAILURE;
            }
        }

        $this->components->info('Deployment preparation completed successfully.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function runStep(string $command, array $arguments): bool
    {
        try {
            $exitCode = $this->call($command, $arguments);
        } catch (Throwable $exception) {
            $this->components->error("Deployment step [{$command}] threw an error: {$exception->getMessage()}");

            return false;
        }

        if ($exitCode !== self::SUCCESS) {
            $this->components->error("Deployment step [{$command}] failed with exit code [{$exitCode}].");

            return false;
        }

        return true;
    }
}
