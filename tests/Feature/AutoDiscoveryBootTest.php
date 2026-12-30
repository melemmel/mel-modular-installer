<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Mel\ModularInstaller\Tests\TestCase;

class AutoDiscoveryBootTest extends TestCase
{
    private bool $autoDiscover = true;

    protected function setUp(): void
    {
        $this->tempModulesPath = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'mel-modular-boot-'
            . bin2hex(random_bytes(6));

        $moduleName = $this->name() === 'test_auto_discover_false_skips_module_registration_on_boot'
            ? 'HiddenBoot'
            : 'PreloadedBoot';

        $this->seedModuleOnDisk($moduleName);

        \Orchestra\Testbench\TestCase::setUp();
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->autoDiscover = $this->name() !== 'test_auto_discover_false_skips_module_registration_on_boot';
        $app['config']->set('modular.auto_discover', $this->autoDiscover);
    }

    public function test_auto_discover_true_loads_lowercase_module_during_application_boot(): void
    {
        $this->getJson('/api/v1/preloaded-boot')
            ->assertOk()
            ->assertExactJson([
                'module' => 'PreloadedBoot',
                'status' => 'ok',
            ]);
    }

    public function test_auto_discover_false_skips_module_registration_on_boot(): void
    {
        $this->getJson('/api/v1/hidden-boot')->assertNotFound();
    }

    private function seedModuleOnDisk(string $name): void
    {
        $files = new Filesystem();
        $slug = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $name) ?? $name);
        $modulePath = $this->tempModulesPath . DIRECTORY_SEPARATOR . $slug;

        $files->ensureDirectoryExists($modulePath . '/app/Http/Controllers/Api');
        $files->ensureDirectoryExists($modulePath . '/app/Providers');
        $files->ensureDirectoryExists($modulePath . '/routes');

        $files->put(
            $modulePath . '/module.json',
            json_encode([
                'name' => $name,
                'slug' => $slug,
                'description' => "{$name} module",
                'version' => '1.0.0',
                'enabled' => true,
                'provider' => "Modules\\{$name}\\Providers\\{$name}ServiceProvider",
                'dependencies' => [],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        $files->put(
            $modulePath . '/app/Http/Controllers/Api/BootController.php',
            <<<PHP
<?php

namespace Modules\\{$name}\\Http\\Controllers\\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class BootController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'module' => '{$name}',
            'status' => 'ok',
        ]);
    }
}
PHP
        );

        $files->put(
            $modulePath . '/routes/api.php',
            <<<PHP
<?php

use Illuminate\Support\Facades\Route;
use Modules\\{$name}\\Http\\Controllers\\Api\\BootController;

Route::get('{$slug}', [BootController::class, 'index']);
PHP
        );

        $files->put(
            $modulePath . '/app/Providers/' . $name . 'ServiceProvider.php',
            <<<PHP
<?php

namespace Modules\\{$name}\\Providers;

use Mel\\ModularInstaller\\Support\\ModuleServiceProvider;

class {$name}ServiceProvider extends ModuleServiceProvider
{
    protected string \$moduleSlug = '{$slug}';

    protected function modulePath(): string
    {
        return dirname(__DIR__, 2);
    }
}
PHP
        );
    }
}
