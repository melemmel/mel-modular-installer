<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Mel\ModularInstaller\ModuleManager;
use Mel\ModularInstaller\Tests\TestCase;

class DeployCommandTest extends TestCase
{
    public function test_deploy_command_succeeds_without_migrations(): void
    {
        $this->artisan('mel:module', ['name' => 'Inventory'])->assertSuccessful();

        $this->artisan('mel:deploy')
            ->assertSuccessful()
            ->expectsOutputToContain('Validated 1 module(s) (1 enabled).')
            ->expectsOutputToContain('Deployment preparation completed successfully.');
    }

    public function test_deploy_command_runs_module_migrations_when_requested(): void
    {
        $this->artisan('mel:module', ['name' => 'Orders'])->assertSuccessful();

        $modulePath = $this->tempModulesPath . '/Orders';
        File::put(
            $modulePath . '/Database/Migrations/2026_01_02_000000_create_orders_records_table.php',
            <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders_records', function (Blueprint $table): void {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders_records');
    }
};
PHP
        );

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $manager->registerProviders();

        $this->artisan('mel:deploy', ['--migrate' => true])
            ->assertSuccessful();

        $this->assertTrue(Schema::hasTable('orders_records'));
    }

    public function test_deploy_blocks_migrations_in_production_without_force_option(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('mel:deploy', ['--migrate' => true])
            ->assertFailed()
            ->expectsOutputToContain('without the --force option');
    }

    public function test_deploy_allows_migrations_in_production_with_force_option(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('mel:deploy', ['--migrate' => true, '--force' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Deployment preparation completed successfully.');
    }

    public function test_deploy_fails_when_a_module_manifest_is_malformed(): void
    {
        $brokenDir = $this->tempModulesPath . '/Corrupt';
        File::ensureDirectoryExists($brokenDir);
        File::put($brokenDir . '/module.json', '{not valid json');

        $this->artisan('mel:deploy')
            ->assertFailed()
            ->expectsOutputToContain('Invalid module [Corrupt]');
    }

    public function test_deploy_fails_when_a_deployment_step_returns_failure(): void
    {
        Artisan::command('optimize', function (): int {
            return Command::FAILURE;
        });

        $this->artisan('mel:deploy')
            ->assertFailed()
            ->expectsOutputToContain('Deployment step [optimize] failed');
    }
}
