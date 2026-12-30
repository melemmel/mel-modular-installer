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

        // Skip TestCase::setUp() re-generating tempModulesPath by calling Orchestra::setUp() directly.
        \Orchestra\Testbench\TestCase::setUp();
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        if ($this->name() === 'test_auto_discover_false_skips_module_registration_on_boot') {
            $this->autoDiscover = false;
        } else {
            $this->autoDiscover = true;
        }

        $app['config']->set('modular.auto_discover', $this->autoDiscover);
    }

    public function test_auto_discover_true_loads_module_during_application_boot(): void
    {
        $this->get('/preloaded-boot')
            ->assertOk()
            ->assertExactJson([
                'module' => 'PreloadedBoot',
                'status' => 'ok',
            ]);
    }

    public function test_auto_discover_false_skips_module_registration_on_boot(): void
    {
        $this->get('/hidden-boot')->assertNotFound();
    }

    private function seedModuleOnDisk(string $name): void
    {
        $files = new Filesystem();
        $modulePath = $this->tempModulesPath . DIRECTORY_SEPARATOR . $name;
        $slug = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $name) ?? $name);

        $files->ensureDirectoryExists($modulePath . '/Controllers');
        $files->ensureDirectoryExists($modulePath . '/Providers');
        $files->ensureDirectoryExists($modulePath . '/Routes');

        $files->put(
            $modulePath . '/module.json',
            json_encode([
                'name' => $name,
                'description' => "{$name} module",
                'version' => '1.0.0',
                'enabled' => true,
                'provider' => "Modules\\{$name}\\Providers\\ModuleServiceProvider",
                'dependencies' => [],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        $files->put(
            $modulePath . '/Controllers/ModuleController.php',
            <<<PHP
<?php

namespace Modules\\{$name}\\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ModuleController extends Controller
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
            $modulePath . '/Routes/web.php',
            <<<PHP
<?php

use Illuminate\Support\Facades\Route;
use Modules\\{$name}\\Controllers\\ModuleController;

Route::prefix('{$slug}')
    ->name('{$slug}.')
    ->group(function () {
        Route::get('/', [ModuleController::class, 'index'])->name('index');
    });
PHP
        );

        $files->put(
            $modulePath . '/Providers/ModuleServiceProvider.php',
            <<<PHP
<?php

namespace Modules\\{$name}\\Providers;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        \$this->loadRoutesFrom(dirname(__DIR__) . '/Routes/web.php');
    }
}
PHP
        );
    }
}
