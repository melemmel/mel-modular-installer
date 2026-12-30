<?php

namespace Mel\ModularInstaller;

use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Mel\ModularInstaller\Console\Commands\DeployCommand;
use Mel\ModularInstaller\Console\Commands\DisableModuleCommand;
use Mel\ModularInstaller\Console\Commands\EnableModuleCommand;
use Mel\ModularInstaller\Console\Commands\InstallCommand;
use Mel\ModularInstaller\Console\Commands\ListModulesCommand;
use Mel\ModularInstaller\Console\Commands\MakeModuleCommand;

class ModularServiceProvider extends ServiceProvider
{
    private static ?Closure $autoloader = null;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/modular.php', 'modular');

        $this->app->singleton(ModuleManager::class, function ($app): ModuleManager {
            return new ModuleManager($app, $app->make(Filesystem::class));
        });

        $this->app->alias(ModuleManager::class, 'modular.manager');

        $this->registerModuleAutoloader();

        $this->app->booting(function (): void {
            /** @var ModuleManager $manager */
            $manager = $this->app->make(ModuleManager::class);

            if ($manager->autoDiscoverEnabled()) {
                $manager->registerProviders();
            }
        });
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/modular.php' => config_path('modular.php'),
        ], 'modular-config');

        $this->commands([
            InstallCommand::class,
            MakeModuleCommand::class,
            ListModulesCommand::class,
            EnableModuleCommand::class,
            DisableModuleCommand::class,
            DeployCommand::class,
        ]);
    }

    private function registerModuleAutoloader(): void
    {
        if (self::$autoloader !== null) {
            spl_autoload_unregister(self::$autoloader);
        }

        $app = $this->app;

        self::$autoloader = static function (string $class) use ($app): void {
            if (! $app->bound('config')) {
                return;
            }

            $namespace = trim((string) $app['config']->get('modular.namespace', 'Modules'), '\\') . '\\';

            if (! str_starts_with($class, $namespace)) {
                return;
            }

            $relativeClass = substr($class, strlen($namespace));

            if ($relativeClass === '' || str_contains($relativeClass, '..')) {
                return;
            }

            $modulesPath = rtrim((string) $app['config']->get('modular.modules_path', base_path('Modules')), '/\\');
            $file = $modulesPath . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        };

        spl_autoload_register(self::$autoloader);
    }
}
