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

    public function test_list_enable_and_disable_module_commands(): void
    {
        $this->artisan('mel:module', ['name' => 'Users'])->assertSuccessful();
        $this->artisan('mel:module', ['name' => 'Settings'])->assertSuccessful();

        $this->artisan('mel:module:disable', ['name' => 'Users'])
            ->assertSuccessful()
            ->expectsOutputToContain('Module [Users] disabled.');

        $manifest = json_decode(
            File::get($this->tempModulesPath . '/Users/module.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertFalse($manifest['enabled']);

        // Disabling again is idempotent.
        $this->artisan('mel:module:disable', ['name' => 'Users'])
            ->assertSuccessful()
            ->expectsOutputToContain('already disabled');

        $this->artisan('mel:module:list')
            ->assertSuccessful()
            ->expectsOutputToContain('Users')
            ->expectsOutputToContain('Disabled')
            ->expectsOutputToContain('Settings')
            ->expectsOutputToContain('Enabled');

        $this->artisan('mel:module:enable', ['name' => 'Users'])
            ->assertSuccessful()
            ->expectsOutputToContain('Module [Users] enabled.');

        $manifestAfterEnable = json_decode(
            File::get($this->tempModulesPath . '/Users/module.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $this->assertTrue($manifestAfterEnable['enabled']);
    }

    public function test_enable_and_disable_fail_for_missing_modules(): void
    {
        $this->artisan('mel:module:enable', ['name' => 'Missing'])
            ->assertFailed()
            ->expectsOutputToContain('was not found');

        $this->artisan('mel:module:disable', ['name' => 'Missing'])
            ->assertFailed()
            ->expectsOutputToContain('was not found');
    }

    public function test_malformed_json_manifest_is_detected_and_reported(): void
    {
        $brokenDir = $this->tempModulesPath . '/Broken';
        File::ensureDirectoryExists($brokenDir);
        File::put($brokenDir . '/module.json', '{ invalid json');

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        $modules = $manager->discover();
        $this->assertSame([], $modules);
        $this->assertArrayHasKey('Broken', $manager->errors());

        $this->artisan('mel:module:list')
            ->assertSuccessful()
            ->expectsOutputToContain('Skipped malformed module [Broken]');

        $this->artisan('mel:module:enable', ['name' => 'Broken'])
            ->assertFailed()
            ->expectsOutputToContain('Malformed JSON');

        $this->expectException(InvalidManifestException::class);
        $manager->discover(strict: true);
    }

    public function test_manifest_missing_required_fields_throws_invalid_manifest_exception(): void
    {
        $incompleteDir = $this->tempModulesPath . '/Incomplete';
        File::ensureDirectoryExists($incompleteDir);
        File::put($incompleteDir . '/module.json', json_encode([
            'name' => 'Incomplete',
            // missing 'provider'
        ]));

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        $this->expectException(InvalidManifestException::class);
        $this->expectExceptionMessage("missing a valid 'provider' field");

        $manager->parseManifest($incompleteDir . '/module.json');
    }

    public function test_config_modules_override_controls_enabled_state(): void
    {
        $this->artisan('mel:module', ['name' => 'Audit'])->assertSuccessful();

        $this->app['config']->set('modular.modules', [
            'Audit' => ['enabled' => false],
        ]);

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $module = $manager->find('Audit');

        $this->assertNotNull($module);
        $this->assertFalse($module->enabled);
        $this->assertSame([], $manager->enabled());
    }
}
