<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Mel\ModularInstaller\ModularServiceProvider;
use Mel\ModularInstaller\ModuleManager;
use Mel\ModularInstaller\Tests\TestCase;

class ServiceProviderAndConfigTest extends TestCase
{
    public function test_composer_json_declares_laravel_package_auto_discovery(): void
    {
        $composerPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'composer.json';
        $composer = json_decode((string) file_get_contents($composerPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertContains(
            ModularServiceProvider::class,
            $composer['extra']['laravel']['providers'] ?? []
        );
    }

    public function test_service_provider_registers_manager_and_commands(): void
    {
        $this->assertInstanceOf(ModuleManager::class, $this->app->make(ModuleManager::class));
        $this->assertSame($this->app->make(ModuleManager::class), $this->app->make('modular.manager'));

        $commands = array_keys(Artisan::all());

        foreach ([
            'mel:install',
            'mel:module',
            'mel:sample',
            'mel:module:list',
            'mel:module:enable',
            'mel:module:disable',
            'mel:module:seed',
            'mel:deploy',
        ] as $expectedCommand) {
            $this->assertContains($expectedCommand, $commands);
        }
    }

    public function test_default_configuration_uses_lowercase_modules_path_and_typescript_frontend_paths(): void
    {
        $defaultConfig = require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'modular.php';

        $this->assertSame(base_path('modules'), $defaultConfig['modules_path']);
        $this->assertSame(resource_path('views/modules'), $defaultConfig['frontend_views_path']);
        $this->assertSame(resource_path('js/modules'), $defaultConfig['frontend_ts_path']);
        $this->assertSame('Modules', $defaultConfig['namespace']);
        $this->assertTrue($defaultConfig['auto_discover']);
        $this->assertSame('api/v1', $defaultConfig['api_prefix']);
        $this->assertSame(['api'], $defaultConfig['api_middleware']);
        $this->assertSame(['web'], $defaultConfig['web_middleware']);
        $this->assertSame([], $defaultConfig['modules']);
    }

    public function test_configuration_can_be_published_with_modular_config_tag(): void
    {
        $configPath = config_path('modular.php');
        File::delete($configPath);

        $this->artisan('vendor:publish', ['--tag' => 'modular-config'])
            ->assertSuccessful();

        $this->assertFileExists($configPath);
        $published = require $configPath;
        $this->assertSame('Modules', $published['namespace']);
        $this->assertSame('api/v1', $published['api_prefix']);
    }

    public function test_install_command_creates_modules_directory_and_publishes_config_without_clobbering(): void
    {
        $configPath = config_path('modular.php');
        File::delete($configPath);

        $this->assertDirectoryDoesNotExist($this->tempModulesPath);

        $this->artisan('mel:install')
            ->assertSuccessful();

        $this->assertDirectoryExists($this->tempModulesPath);
        $this->assertFileExists($configPath);

        File::put($configPath, "<?php return ['namespace' => 'CustomModules'];\n");

        $this->artisan('mel:install')
            ->assertSuccessful();

        $preserved = require $configPath;
        $this->assertSame('CustomModules', $preserved['namespace']);
    }

    public function test_install_command_with_samples_installs_flat_backend_modules_and_typescript_frontend(): void
    {
        $this->artisan('mel:install', ['--with-samples' => true])
            ->assertSuccessful();

        $this->assertDirectoryExists($this->tempModulesPath . '/rbac');
        $this->assertDirectoryExists($this->tempModulesPath . '/users');

        foreach (['rbac', 'users'] as $slug) {
            $moduleRoot = $this->tempModulesPath . "/{$slug}";
            $this->assertDirectoryDoesNotExist($moduleRoot . '/app');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Http');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/views');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/js');
            $rootDirs = array_map('basename', glob($moduleRoot . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
            $this->assertNotContains('resources', $rootDirs);
        }

        // TypeScript + Blade frontend in Laravel's default resources/ directory
        $this->assertFileExists(resource_path('js/modules/shared/http.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/types.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/api.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/index.ts'));
        $this->assertFileExists(resource_path('js/modules/users/types.ts'));
        $this->assertFileExists(resource_path('js/modules/users/api.ts'));
        $this->assertFileExists(resource_path('js/modules/users/index.ts'));
        $this->assertFileExists(resource_path('views/modules/rbac/index.blade.php'));
        $this->assertFileExists(resource_path('views/modules/users/index.blade.php'));
    }
}
