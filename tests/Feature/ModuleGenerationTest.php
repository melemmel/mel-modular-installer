<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Mel\ModularInstaller\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ModuleGenerationTest extends TestCase
{
    public function test_module_command_generates_expected_directory_structure_and_manifest(): void
    {
        $this->artisan('mel:module', ['name' => 'Users'])
            ->assertSuccessful();

        $moduleRoot = $this->tempModulesPath . DIRECTORY_SEPARATOR . 'Users';

        $this->assertDirectoryExists($moduleRoot . '/Database/Migrations');
        $this->assertDirectoryExists($moduleRoot . '/Database/Seeders');
        $this->assertDirectoryExists($moduleRoot . '/Controllers');
        $this->assertDirectoryExists($moduleRoot . '/Models');
        $this->assertDirectoryExists($moduleRoot . '/Providers');
        $this->assertDirectoryExists($moduleRoot . '/Resources/Views');
        $this->assertDirectoryExists($moduleRoot . '/Routes');

        $this->assertFileExists($moduleRoot . '/Controllers/ModuleController.php');
        $this->assertFileExists($moduleRoot . '/Providers/ModuleServiceProvider.php');
        $this->assertFileExists($moduleRoot . '/Routes/api.php');
        $this->assertFileExists($moduleRoot . '/Routes/web.php');
        $this->assertFileExists($moduleRoot . '/module.json');

        $manifest = json_decode((string) file_get_contents($moduleRoot . '/module.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([
            'name' => 'Users',
            'description' => 'Users module',
            'version' => '1.0.0',
            'enabled' => true,
            'provider' => 'Modules\\Users\\Providers\\ModuleServiceProvider',
            'dependencies' => [],
        ], $manifest);
    }

    #[DataProvider('invalidModuleNamesProvider')]
    public function test_module_command_rejects_invalid_module_names(string $invalidName): void
    {
        $this->artisan('mel:module', ['name' => $invalidName])
            ->assertFailed();

        $this->assertDirectoryDoesNotExist($this->tempModulesPath . DIRECTORY_SEPARATOR . $invalidName);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidModuleNamesProvider(): array
    {
        return [
            'lowercase start' => ['users'],
            'leading digit' => ['123Users'],
            'contains space' => ['User Reports'],
            'contains hyphen' => ['User-Reports'],
            'contains underscore' => ['User_Reports'],
            'path traversal' => ['../Users'],
            'slash separator' => ['Admin/Users'],
            'php reserved keyword Class' => ['Class'],
            'php reserved keyword Namespace' => ['Namespace'],
            'php reserved keyword Interface' => ['Interface'],
        ];
    }

    public function test_duplicate_module_generation_fails(): void
    {
        $this->artisan('mel:module', ['name' => 'Reports'])
            ->assertSuccessful();

        $this->artisan('mel:module', ['name' => 'Reports'])
            ->assertFailed()
            ->expectsOutputToContain('already exists');
    }
}
