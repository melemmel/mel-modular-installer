<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Mel\ModularInstaller\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ModuleGenerationTest extends TestCase
{
    public function test_module_command_generates_clean_backend_module_without_app_or_resources_folders(): void
    {
        $this->artisan('mel:module', ['name' => 'user-profiles'])
            ->assertSuccessful();

        $moduleRoot = $this->tempModulesPath . DIRECTORY_SEPARATOR . 'user-profiles';

        // No redundant app/ or resources/ directories inside backend modules/
        $this->assertDirectoryExists($moduleRoot);
        $this->assertDirectoryDoesNotExist($moduleRoot . '/app');
        $this->assertDirectoryDoesNotExist($moduleRoot . '/resources');

        // Direct backend structure inside modules/user-profiles/
        $this->assertDirectoryExists($moduleRoot . '/Http/Controllers/Api');
        $this->assertDirectoryExists($moduleRoot . '/Http/Controllers/Web');
        $this->assertDirectoryExists($moduleRoot . '/Http/Middleware');
        $this->assertDirectoryExists($moduleRoot . '/Http/Requests');
        $this->assertDirectoryExists($moduleRoot . '/Http/Resources');
        $this->assertDirectoryExists($moduleRoot . '/Models');
        $this->assertDirectoryExists($moduleRoot . '/Policies');
        $this->assertDirectoryExists($moduleRoot . '/Providers');
        $this->assertDirectoryExists($moduleRoot . '/Services');
        $this->assertDirectoryExists($moduleRoot . '/database/factories');
        $this->assertDirectoryExists($moduleRoot . '/database/migrations');
        $this->assertDirectoryExists($moduleRoot . '/database/seeders');
        $this->assertDirectoryExists($moduleRoot . '/routes');

        $this->assertFileExists($moduleRoot . '/Http/Controllers/Api/UserProfileController.php');
        $this->assertFileExists($moduleRoot . '/Http/Controllers/Web/UserProfilePageController.php');
        $this->assertFileExists($moduleRoot . '/Http/Requests/StoreUserProfileRequest.php');
        $this->assertFileExists($moduleRoot . '/Http/Resources/UserProfileResource.php');
        $this->assertFileExists($moduleRoot . '/Services/UserProfileService.php');
        $this->assertFileExists($moduleRoot . '/Providers/UserProfilesServiceProvider.php');
        $this->assertFileExists($moduleRoot . '/database/seeders/UserProfilesModuleSeeder.php');
        $this->assertFileExists($moduleRoot . '/routes/api.php');
        $this->assertFileExists($moduleRoot . '/routes/web.php');
        $this->assertFileExists($moduleRoot . '/module.json');

        // Frontend assets placed in Laravel's default resources/ directory
        $this->assertFileExists(resource_path('views/modules/user-profiles/index.blade.php'));
        $this->assertFileExists(resource_path('js/modules/user-profiles.js'));

        $manifest = json_decode((string) file_get_contents($moduleRoot . '/module.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([
            'name' => 'UserProfiles',
            'slug' => 'user-profiles',
            'description' => 'UserProfiles module',
            'version' => '1.0.0',
            'enabled' => true,
            'provider' => 'Modules\\UserProfiles\\Providers\\UserProfilesServiceProvider',
            'dependencies' => [],
        ], $manifest);
    }

    public function test_capitalized_input_still_creates_lowercase_module_folder(): void
    {
        $this->artisan('mel:module', ['name' => 'Reports'])
            ->assertSuccessful();

        $entries = array_map('basename', glob($this->tempModulesPath . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
        $this->assertContains('reports', $entries);
        $this->assertNotContains('Reports', $entries);
    }

    #[DataProvider('invalidModuleNamesProvider')]
    public function test_module_command_rejects_invalid_module_names(string $invalidName): void
    {
        $this->artisan('mel:module', ['name' => $invalidName])
            ->assertFailed();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidModuleNamesProvider(): array
    {
        return [
            'leading digit' => ['123users'],
            'contains space' => ['user reports'],
            'leading hyphen' => ['-reports'],
            'trailing hyphen' => ['reports-'],
            'double hyphen' => ['user--reports'],
            'path traversal' => ['../users'],
            'slash separator' => ['admin/users'],
            'php reserved keyword class' => ['class'],
            'php reserved keyword Namespace' => ['Namespace'],
            'php reserved keyword Interface' => ['Interface'],
        ];
    }

    public function test_duplicate_module_generation_fails_across_casing_variants(): void
    {
        $this->artisan('mel:module', ['name' => 'reports'])
            ->assertSuccessful();

        $this->artisan('mel:module', ['name' => 'Reports'])
            ->assertFailed()
            ->expectsOutputToContain('already exists');
    }
}
