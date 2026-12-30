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
            'mel:admin',
            'mel:skills',
            'mel:module:list',
            'mel:module:enable',
            'mel:module:disable',
            'mel:module:seed',
            'mel:deploy',
        ] as $expectedCommand) {
            $this->assertContains($expectedCommand, $commands);
        }
    }

    public function test_default_configuration_has_expected_paths_and_api_settings(): void
    {
        $defaultConfig = require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'modular.php';

        $this->assertSame(base_path('modules'), $defaultConfig['modules_path']);
        $this->assertSame(resource_path('views/modules'), $defaultConfig['frontend_views_path']);
        $this->assertSame(resource_path('js/modules'), $defaultConfig['frontend_ts_path']);
        $this->assertSame(resource_path('views/admin'), $defaultConfig['admin_views_path']);
        $this->assertSame(resource_path('views/components/admin'), $defaultConfig['admin_components_path']);
        $this->assertSame(base_path('.agents/skills'), $defaultConfig['skills_path']);
        $this->assertSame('Modules', $defaultConfig['namespace']);
        $this->assertTrue($defaultConfig['auto_discover']);
        $this->assertSame('api/v1', $defaultConfig['api_prefix']);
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

    public function test_install_command_creates_modules_and_publishes_config_without_clobbering(): void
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

    public function test_install_command_with_samples_installs_studlycase_modules_and_clean_light_admin_ui(): void
    {
        $this->artisan('mel:install', ['--with-samples' => true])
            ->assertSuccessful();

        $moduleDirs = array_map('basename', glob($this->tempModulesPath . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
        $this->assertContains('Auth', $moduleDirs);
        $this->assertContains('Rbac', $moduleDirs);
        $this->assertContains('Users', $moduleDirs);

        foreach (['Auth', 'Rbac', 'Users'] as $folder) {
            $moduleRoot = $this->tempModulesPath . "/{$folder}";
            $this->assertDirectoryDoesNotExist($moduleRoot . '/app');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Http');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/views');
        }

        $this->assertFileExists(resource_path('css/admin.css'));
        $this->assertFileExists(resource_path('js/admin.ts'));
        $this->assertFileExists(resource_path('views/admin/dashboard.blade.php'));
        $this->assertFileExists(resource_path('views/admin/components.blade.php'));
        $this->assertFileExists(resource_path('views/components/admin/layout.blade.php'));
        $this->assertFileExists(resource_path('views/components/admin/auth-layout.blade.php'));

        $css = (string) file_get_contents(resource_path('css/admin.css'));
        $this->assertStringContainsString('Plus Jakarta Sans', $css);
        $this->assertStringContainsString('#5E9C4B', $css);
        $this->assertStringContainsString('#93C572', $css);
        $this->assertStringNotContainsString('gradient', $css);
        $this->assertStringNotContainsString('data-bs-theme="dark"', $css);

        $this->assertFileExists(resource_path('js/modules/shared/http.ts'));
        $this->assertFileExists(resource_path('js/modules/auth/api.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/api.ts'));
        $this->assertFileExists(resource_path('js/modules/users/api.ts'));
    }

    public function test_standalone_admin_and_skills_commands_succeed(): void
    {
        $this->artisan('mel:admin')->assertSuccessful();
        $this->assertFileExists(resource_path('css/admin.css'));
        $this->assertFileExists(resource_path('js/admin.ts'));

        $this->artisan('mel:skills')->assertSuccessful();
    }
}
