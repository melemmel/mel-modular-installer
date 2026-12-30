<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Mel\ModularInstaller\ModuleManager;
use Mel\ModularInstaller\Tests\TestCase;

class ModuleLoadingTest extends TestCase
{
    public function test_enabled_module_loads_separated_api_web_views_and_migrations(): void
    {
        $this->artisan('mel:module', ['name' => 'catalog'])->assertSuccessful();

        $modulePath = $this->tempModulesPath . '/catalog';

        File::put(
            $modulePath . '/database/migrations/2026_01_01_000000_create_catalog_items_table.php',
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

        // Backend API GET (Resource + Service)
        $this->getJson('/api/v1/catalog')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'module' => 'Catalog',
                    'slug' => 'catalog',
                    'status' => 'ok',
                ],
            ]);

        // Backend API POST validation via FormRequest
        $this->postJson('/api/v1/catalog', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->postJson('/api/v1/catalog', ['name' => 'Widget'])
            ->assertCreated()
            ->assertExactJson([
                'data' => [
                    'module' => 'Catalog',
                    'slug' => 'catalog',
                    'name' => 'Widget',
                    'status' => 'created',
                ],
            ]);

        // Separated Frontend Web View
        $this->get('/catalog')
            ->assertOk()
            ->assertSee('Catalog')
            ->assertSee('/api/v1/catalog');

        // Migration loading
        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasTable('catalog_items'));
    }

    public function test_disabled_module_is_not_registered(): void
    {
        $this->artisan('mel:module', ['name' => 'billing'])->assertSuccessful();
        $this->artisan('mel:module:disable', ['name' => 'billing'])->assertSuccessful();

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $registered = $manager->registerProviders();

        $this->assertSame([], $registered);

        $this->get('/billing')->assertNotFound();
        $this->getJson('/api/v1/billing')->assertNotFound();
    }
}
