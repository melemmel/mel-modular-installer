<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Mel\ModularInstaller\ModuleManager;
use Mel\ModularInstaller\Tests\TestCase;

class ModuleLoadingTest extends TestCase
{
    public function test_enabled_module_loads_web_routes_api_routes_migrations_and_views(): void
    {
        $this->artisan('mel:module', ['name' => 'Catalog'])->assertSuccessful();

        $modulePath = $this->tempModulesPath . '/Catalog';

        // Add an API route to verify Routes/api.php is loaded by the module provider.
        File::append(
            $modulePath . '/Routes/api.php',
            "\nRoute::get('/api/catalog/ping', fn () => response()->json(['pong' => true]));\n"
        );

        // Add a view to verify Resources/Views is registered under the module slug namespace.
        File::put(
            $modulePath . '/Resources/Views/welcome.blade.php',
            'Hello from Catalog module'
        );

        // Add a migration to verify Database/Migrations is loaded by the module provider.
        File::put(
            $modulePath . '/Database/Migrations/2026_01_01_000000_create_catalog_items_table.php',
            <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('catalog_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_items');
    }
};
PHP
        );

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $registered = $manager->registerProviders();

        $this->assertCount(1, $registered);
        $this->assertSame('Catalog', $registered[0]->name);

        // Verify web route
        $this->get('/catalog')
            ->assertOk()
            ->assertExactJson([
                'module' => 'Catalog',
                'status' => 'ok',
            ]);

        // Verify API route
        $this->get('/api/catalog/ping')
            ->assertOk()
            ->assertExactJson(['pong' => true]);

        // Verify view loading
        $this->assertSame('Hello from Catalog module', trim(view('catalog::welcome')->render()));

        // Verify migration loading
        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasTable('catalog_items'));
    }

    public function test_disabled_module_is_not_registered(): void
    {
        $this->artisan('mel:module', ['name' => 'Billing'])->assertSuccessful();
        $this->artisan('mel:module:disable', ['name' => 'Billing'])->assertSuccessful();

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $registered = $manager->registerProviders();

        $this->assertSame([], $registered);

        $this->get('/billing')->assertNotFound();
    }
}
