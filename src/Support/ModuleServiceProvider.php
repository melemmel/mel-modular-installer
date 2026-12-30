<?php

namespace Mel\ModularInstaller\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Lowercase module slug (e.g. "users", "rbac").
     */
    protected string $moduleSlug = '';

    /**
     * Absolute path to the module root directory (e.g. base_path('modules/users')).
     */
    abstract protected function modulePath(): string;

    public function boot(): void
    {
        $path = rtrim($this->modulePath(), '/\\');

        $this->loadModuleRoutes($path);
        $this->loadModuleMigrations($path);
        $this->loadModuleViews($path);

        $this->bootModule();
    }

    /**
     * Hook for subclasses to register policies, gates, middleware, or observers.
     */
    protected function bootModule(): void
    {
        //
    }

    protected function loadModuleRoutes(string $path): void
    {
        $webRoutes = $path . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
        if (is_file($webRoutes)) {
            $webMiddleware = $this->app['config']->get('modular.web_middleware', ['web']);

            Route::middleware($webMiddleware)->group($webRoutes);
        }

        $apiRoutes = $path . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';
        if (is_file($apiRoutes)) {
            $apiMiddleware = $this->app['config']->get('modular.api_middleware', ['api']);
            $apiPrefix = trim((string) $this->app['config']->get('modular.api_prefix', 'api/v1'), '/');

            $registrar = Route::middleware($apiMiddleware);
            if ($apiPrefix !== '') {
                $registrar = $registrar->prefix($apiPrefix);
            }

            $registrar->group($apiRoutes);
        }
    }

    protected function loadModuleMigrations(string $path): void
    {
        $migrationsPath = $path . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';

        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    protected function loadModuleViews(string $path): void
    {
        $viewsPath = $path . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views';

        if (is_dir($viewsPath) && $this->moduleSlug !== '') {
            $this->loadViewsFrom($viewsPath, $this->moduleSlug);
        }
    }
}
