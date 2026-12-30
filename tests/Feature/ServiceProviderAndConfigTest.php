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
        $this->assertSame(resource_path('views/mel-admin'), $defaultConfig['admin_views_path']);
        $this->assertSame(resource_path('views/components/mel'), $defaultConfig['admin_components_path']);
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

    public function test_install_command_creates_modules_publishes_config_and_installs_agent_skills(): void
    {
        $configPath = config_path('modular.php');
        File::delete($configPath);

        $this->assertDirectoryDoesNotExist($this->tempModulesPath);

        $this->artisan('mel:install')
            ->assertSuccessful();

        $this->assertDirectoryExists($this->tempModulesPath);
        $this->assertFileExists($configPath);

        // AI Agent skills are pre-installed automatically
        $this->assertFileExists($this->tempSkillsPath . '/laravel-modular-monolith/SKILL.md');
        $this->assertFileExists($this->tempSkillsPath . '/mel-bootstrap-admin/SKILL.md');
        $this->assertFileExists($this->tempSkillsPath . '/bootstrap-color-system/SKILL.md');
        $this->assertFileExists($this->tempSkillsPath . '/bootstrap-component/SKILL.md');

        File::put($configPath, "<?php return ['namespace' => 'CustomModules'];\n");

        $this->artisan('mel:install')
            ->assertSuccessful();

        $preserved = require $configPath;
        $this->assertSame('CustomModules', $preserved['namespace']);
    }

    public function test_install_command_with_samples_installs_studlycase_modules_admin_dashboard_and_skills(): void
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

        // Mel Bootstrap Admin Dashboard files in resources/
        $this->assertFileExists(resource_path('css/mel-admin.css'));
        $this->assertFileExists(resource_path('js/mel-admin.ts'));
        $this->assertFileExists(resource_path('views/mel-admin/dashboard.blade.php'));
        $this->assertFileExists(resource_path('views/mel-admin/components.blade.php'));
        $this->assertFileExists(resource_path('views/components/mel/layout.blade.php'));
        $this->assertFileExists(resource_path('views/components/mel/auth-layout.blade.php'));
        $this->assertFileExists(resource_path('views/components/mel/stat-card.blade.php'));
        $this->assertFileExists(resource_path('views/components/mel/modal.blade.php'));
        $this->assertFileExists(resource_path('views/components/mel/accordion.blade.php'));
        $this->assertFileExists(resource_path('views/components/mel/offcanvas.blade.php'));

        // TypeScript clients for Auth, Rbac, Users
        $this->assertFileExists(resource_path('js/modules/shared/http.ts'));
        $this->assertFileExists(resource_path('js/modules/auth/api.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/api.ts'));
        $this->assertFileExists(resource_path('js/modules/users/api.ts'));
    }

    public function test_standalone_admin_and_skills_commands_succeed(): void
    {
        $this->artisan('mel:admin')->assertSuccessful();
        $this->assertFileExists(resource_path('css/mel-admin.css'));
        $this->assertFileExists(resource_path('js/mel-admin.ts'));

        $this->artisan('mel:skills')->assertSuccessful();
        $this->assertFileExists($this->tempSkillsPath . '/laravel-modular-monolith/SKILL.md');
    }
}
