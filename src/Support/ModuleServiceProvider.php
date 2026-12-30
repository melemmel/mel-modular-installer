<?php

namespace Mel\ModularInstaller\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Lowercase URL slug (e.g. "users", "rbac", "auth").
     */
    protected string $moduleSlug = '';

    /**
     * Absolute path to the module root directory (e.g. base_path('modules/Users')).
     */
    abstract protected function modulePath(): string;

    public function boot(): void
    {
        $path = rtrim($this->modulePath(), '/\\');

        $this->loadModuleRoutes($path);
        $this->loadModuleMigrations($path);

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
        $webRoutes = $this->resolveExistingFile($path, ['Routes/web.php', 'routes/web.php']);
        if ($webRoutes !== null) {
            $webMiddleware = $this->app['config']->get('modular.web_middleware', ['web']);

            Route::middleware($webMiddleware)->group($webRoutes);
        }

        $apiRoutes = $this->resolveExistingFile($path, ['Routes/api.php', 'routes/api.php']);
        if ($apiRoutes !== null) {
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
        foreach (['Database/Migrations', 'database/migrations'] as $relative) {
            $migrationsPath = $path . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (is_dir($migrationsPath)) {
                $this->loadMigrationsFrom($migrationsPath);

                return;
            }
        }
    }

    /**
     * @param  array<int, string>  $relativeCandidates
     */
    private function resolveExistingFile(string $basePath, array $relativeCandidates): ?string
    {
        foreach ($relativeCandidates as $relative) {
            $candidate = $basePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
