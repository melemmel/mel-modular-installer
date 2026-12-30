<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Mel\ModularInstaller\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ModuleGenerationTest extends TestCase
{
    public function test_module_command_generates_studlycase_module_and_database_folders_with_typescript_frontend(): void
    {
        $this->artisan('mel:module', ['name' => 'user-profiles'])
            ->assertSuccessful();

        $moduleRoot = $this->tempModulesPath . DIRECTORY_SEPARATOR . 'UserProfiles';

        // Exact StudlyCase module folder name inside modules/
        $parentDirs = array_map('basename', glob($this->tempModulesPath . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
        $this->assertContains('UserProfiles', $parentDirs);
        $this->assertNotContains('user-profiles', $parentDirs);

        // No redundant app/, Http/, or frontend views/js directories inside backend modules/
        $this->assertDirectoryExists($moduleRoot);
        $this->assertDirectoryDoesNotExist($moduleRoot . '/app');
        $this->assertDirectoryDoesNotExist($moduleRoot . '/Http');
        $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/views');
        $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/js');

        // Exact StudlyCase subdirectories including Database and Routes
        $rootDirs = array_map('basename', glob($moduleRoot . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
        foreach (['Controllers', 'Database', 'Middleware', 'Models', 'Policies', 'Providers', 'Requests', 'Resources', 'Routes', 'Services'] as $expectedDir) {
            $this->assertContains($expectedDir, $rootDirs);
        }
        $this->assertNotContains('database', $rootDirs);
        $this->assertNotContains('resources', $rootDirs);

        $this->assertFileExists($moduleRoot . '/Controllers/Api/UserProfileController.php');
        $this->assertFileExists($moduleRoot . '/Controllers/Web/UserProfilePageController.php');
        $this->assertFileExists($moduleRoot . '/Requests/StoreUserProfileRequest.php');
        $this->assertFileExists($moduleRoot . '/Resources/UserProfileResource.php');
        $this->assertFileExists($moduleRoot . '/Services/UserProfileService.php');
        $this->assertFileExists($moduleRoot . '/Providers/UserProfilesServiceProvider.php');
        $this->assertFileExists($moduleRoot . '/Database/Seeders/UserProfilesModuleSeeder.php');
        $this->assertFileExists($moduleRoot . '/Routes/api.php');
        $this->assertFileExists($moduleRoot . '/Routes/web.php');
        $this->assertFileExists($moduleRoot . '/module.json');

        // TypeScript + Blade frontend in Laravel's default resources/ directory
        $this->assertFileExists(resource_path('views/modules/user-profiles/index.blade.php'));
        $this->assertFileExists(resource_path('js/modules/shared/http.ts'));
        $this->assertFileExists(resource_path('js/modules/user-profiles/types.ts'));
        $this->assertFileExists(resource_path('js/modules/user-profiles/api.ts'));
        $this->assertFileExists(resource_path('js/modules/user-profiles/index.ts'));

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

    public function test_lowercase_input_creates_studlycase_module_folder(): void
    {
        $this->artisan('mel:module', ['name' => 'reports'])
            ->assertSuccessful();

        $entries = array_map('basename', glob($this->tempModulesPath . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
        $this->assertContains('Reports', $entries);
        $this->assertNotContains('reports', $entries);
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
        $this->artisan('mel:module', ['name' => 'Reports'])
            ->assertSuccessful();

        $this->artisan('mel:module', ['name' => 'reports'])
            ->assertFailed()
            ->expectsOutputToContain('already exists');
    }
}
