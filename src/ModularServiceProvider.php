<?php

namespace Mel\ModularInstaller;

use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Mel\ModularInstaller\Console\Commands\DeployCommand;
use Mel\ModularInstaller\Console\Commands\DisableModuleCommand;
use Mel\ModularInstaller\Console\Commands\EnableModuleCommand;
use Mel\ModularInstaller\Console\Commands\InstallCommand;
use Mel\ModularInstaller\Console\Commands\InstallSampleCommand;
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
            InstallSampleCommand::class,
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

            $segments = explode('\\', $relativeClass);
            if (count($segments) < 2) {
                return;
            }

            $moduleSegment = array_shift($segments);
            $moduleSlug = Str::kebab($moduleSegment);
            $subPath = implode(DIRECTORY_SEPARATOR, $segments) . '.php';
            $modulesPath = rtrim((string) $app['config']->get('modular.modules_path', base_path('modules')), '/\\');

            $candidates = [
                // Laravel-docs-aligned lowercase module with app/ source root
                $modulesPath . DIRECTORY_SEPARATOR . $moduleSlug . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $subPath,
            ];

            // Map Modules\{Name}\Database\Seeders\* and Factories\* -> modules/{slug}/database/seeders/*
            if (isset($segments[0]) && strcasecmp($segments[0], 'Database') === 0 && isset($segments[1])) {
                $dbFolder = strtolower($segments[1]);
                $remaining = array_slice($segments, 2);
                if ($remaining !== []) {
                    $candidates[] = $modulesPath
                        . DIRECTORY_SEPARATOR . $moduleSlug
                        . DIRECTORY_SEPARATOR . 'database'
                        . DIRECTORY_SEPARATOR . $dbFolder
                        . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $remaining) . '.php';
                }
            }

            // Legacy / direct fallbacks
            $candidates[] = $modulesPath . DIRECTORY_SEPARATOR . $moduleSlug . DIRECTORY_SEPARATOR . $subPath;
            $candidates[] = $modulesPath . DIRECTORY_SEPARATOR . $moduleSegment . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $subPath;
            $candidates[] = $modulesPath . DIRECTORY_SEPARATOR . $moduleSegment . DIRECTORY_SEPARATOR . $subPath;

            foreach ($candidates as $file) {
                if (is_file($file)) {
                    require_once $file;

                    return;
                }
            }
        };

        spl_autoload_register(self::$autoloader);
    }
}
