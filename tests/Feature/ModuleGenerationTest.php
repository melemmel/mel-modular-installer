<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Mel\ModularInstaller\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ModuleGenerationTest extends TestCase
{
    public function test_module_command_generates_lowercase_laravel_docs_structure_and_manifest(): void
    {
        $this->artisan('mel:module', ['name' => 'user-profiles'])
            ->assertSuccessful();

        $moduleRoot = $this->tempModulesPath . DIRECTORY_SEPARATOR . 'user-profiles';

        // Lowercase module folder and Laravel-docs sub-structure
        $this->assertDirectoryExists($moduleRoot);
        $this->assertDirectoryExists($moduleRoot . '/app/Http/Controllers/Api');
        $this->assertDirectoryExists($moduleRoot . '/app/Http/Controllers/Web');
        $this->assertDirectoryExists($moduleRoot . '/app/Http/Middleware');
        $this->assertDirectoryExists($moduleRoot . '/app/Http/Requests');
        $this->assertDirectoryExists($moduleRoot . '/app/Http/Resources');
        $this->assertDirectoryExists($moduleRoot . '/app/Models');
        $this->assertDirectoryExists($moduleRoot . '/app/Policies');
        $this->assertDirectoryExists($moduleRoot . '/app/Providers');
        $this->assertDirectoryExists($moduleRoot . '/app/Services');
        $this->assertDirectoryExists($moduleRoot . '/database/factories');
        $this->assertDirectoryExists($moduleRoot . '/database/migrations');
        $this->assertDirectoryExists($moduleRoot . '/database/seeders');
        $this->assertDirectoryExists($moduleRoot . '/resources/js');
        $this->assertDirectoryExists($moduleRoot . '/resources/views');
        $this->assertDirectoryExists($moduleRoot . '/routes');

        // Separated backend API & frontend files
        $this->assertFileExists($moduleRoot . '/app/Http/Controllers/Api/UserProfileController.php');
        $this->assertFileExists($moduleRoot . '/app/Http/Controllers/Web/UserProfilePageController.php');
        $this->assertFileExists($moduleRoot . '/app/Http/Requests/StoreUserProfileRequest.php');
        $this->assertFileExists($moduleRoot . '/app/Http/Resources/UserProfileResource.php');
        $this->assertFileExists($moduleRoot . '/app/Services/UserProfileService.php');
        $this->assertFileExists($moduleRoot . '/app/Providers/UserProfilesServiceProvider.php');
        $this->assertFileExists($moduleRoot . '/resources/views/index.blade.php');
        $this->assertFileExists($moduleRoot . '/resources/js/user-profiles.js');
        $this->assertFileExists($moduleRoot . '/routes/api.php');
        $this->assertFileExists($moduleRoot . '/routes/web.php');
        $this->assertFileExists($moduleRoot . '/module.json');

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
