<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Support\Facades\File;
use Mel\ModularInstaller\Exceptions\InvalidManifestException;
use Mel\ModularInstaller\ModuleManager;
use Mel\ModularInstaller\Tests\TestCase;

class ManifestAndToggleTest extends TestCase
{
    public function test_list_command_handles_empty_modules_directory(): void
    {
        $this->artisan('mel:module:list')
            ->assertSuccessful()
            ->expectsOutputToContain('No modules found.');
    }

    public function test_list_enable_and_disable_module_commands_support_slug_and_name(): void
    {
        $this->artisan('mel:module', ['name' => 'accounts'])->assertSuccessful();
        $this->artisan('mel:module', ['name' => 'settings'])->assertSuccessful();

        $this->artisan('mel:module:disable', ['name' => 'accounts'])
            ->assertSuccessful()
            ->expectsOutputToContain('Module [Accounts] disabled.');

        $manifest = json_decode(
            File::get($this->tempModulesPath . '/accounts/module.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertFalse($manifest['enabled']);

        $this->artisan('mel:module:disable', ['name' => 'Accounts'])
            ->assertSuccessful()
            ->expectsOutputToContain('already disabled');

        $this->artisan('mel:module:list')
            ->assertSuccessful()
            ->expectsOutputToContain('Accounts')
            ->expectsOutputToContain('accounts')
            ->expectsOutputToContain('Disabled')
            ->expectsOutputToContain('Settings')
            ->expectsOutputToContain('Enabled');

        $this->artisan('mel:module:enable', ['name' => 'accounts'])
            ->assertSuccessful()
            ->expectsOutputToContain('Module [Accounts] enabled.');

        $manifestAfterEnable = json_decode(
            File::get($this->tempModulesPath . '/accounts/module.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertTrue($manifestAfterEnable['enabled']);
    }

    public function test_enable_and_disable_fail_for_missing_modules(): void
    {
        $this->artisan('mel:module:enable', ['name' => 'missing'])
            ->assertFailed()
            ->expectsOutputToContain('was not found');

        $this->artisan('mel:module:disable', ['name' => 'missing'])
            ->assertFailed()
            ->expectsOutputToContain('was not found');
    }

    public function test_malformed_json_manifest_is_detected_and_reported(): void
    {
        $brokenDir = $this->tempModulesPath . '/broken';
        File::ensureDirectoryExists($brokenDir);
        File::put($brokenDir . '/module.json', '{ invalid json');

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        $modules = $manager->discover();
        $this->assertSame([], $modules);
        $this->assertArrayHasKey('broken', $manager->errors());

        $this->artisan('mel:module:list')
            ->assertSuccessful()
            ->expectsOutputToContain('Skipped malformed module [broken]');

        $this->artisan('mel:module:enable', ['name' => 'broken'])
            ->assertFailed()
            ->expectsOutputToContain('Malformed JSON');

        $this->expectException(InvalidManifestException::class);
        $manager->discover(strict: true);
    }

    public function test_manifest_missing_required_fields_throws_invalid_manifest_exception(): void
    {
        $incompleteDir = $this->tempModulesPath . '/incomplete';
        File::ensureDirectoryExists($incompleteDir);
        File::put($incompleteDir . '/module.json', json_encode([
            'name' => 'Incomplete',
        ]));

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        $this->expectException(InvalidManifestException::class);
        $this->expectExceptionMessage("missing a valid 'provider' field");

        $manager->parseManifest($incompleteDir . '/module.json');
    }

    public function test_config_modules_override_controls_enabled_state(): void
    {
        $this->artisan('mel:module', ['name' => 'audit'])->assertSuccessful();

        $this->app['config']->set('modular.modules', [
            'audit' => ['enabled' => false],
        ]);

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $module = $manager->find('audit');

        $this->assertNotNull($module);
        $this->assertFalse($module->enabled);
        $this->assertSame([], $manager->enabled());
    }
}
