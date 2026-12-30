<?php

namespace Mel\ModularInstaller\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mel\ModularInstaller\ModuleManager;
use Mel\ModularInstaller\Tests\TestCase;

class SampleModulesTest extends TestCase
{
    public function test_sample_command_rejects_unknown_preset(): void
    {
        $this->artisan('mel:sample', ['preset' => 'unknown-preset'])
            ->assertFailed()
            ->expectsOutputToContain('Unknown sample module');
    }

    public function test_users_and_rbac_sample_modules_end_to_end_flat_backend_typescript_frontend_and_non_conflicting_seeders(): void
    {
        $this->artisan('mel:sample', ['--all' => true])
            ->assertSuccessful();

        // Verify backend modules have NO nested app/, Http/, or frontend views/js folders
        foreach (['rbac', 'users'] as $slug) {
            $moduleRoot = $this->tempModulesPath . "/{$slug}";
            $this->assertDirectoryExists($moduleRoot);
            $this->assertDirectoryDoesNotExist($moduleRoot . '/app');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Http');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/views');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/js');
            $rootDirs = array_map('basename', glob($moduleRoot . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
            $this->assertNotContains('resources', $rootDirs);
            $this->assertDirectoryExists($moduleRoot . '/Controllers/Api');
            $this->assertDirectoryExists($moduleRoot . '/Controllers/Web');
            $this->assertDirectoryExists($moduleRoot . '/Requests');
            $this->assertDirectoryExists($moduleRoot . '/Resources');
            $this->assertDirectoryExists($moduleRoot . '/Services');
        }

        // Verify TypeScript + Blade frontend files live in default Laravel resources/ directory
        $this->assertFileExists(resource_path('js/modules/shared/http.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/types.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/api.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/index.ts'));
        $this->assertFileExists(resource_path('js/modules/users/types.ts'));
        $this->assertFileExists(resource_path('js/modules/users/api.ts'));
        $this->assertFileExists(resource_path('js/modules/users/index.ts'));
        $this->assertFileExists(resource_path('views/modules/rbac/index.blade.php'));
        $this->assertFileExists(resource_path('views/modules/users/index.blade.php'));

        $this->assertStringContainsString('export interface User', (string) file_get_contents(resource_path('js/modules/users/types.ts')));
        $this->assertStringContainsString('export function listUsers', (string) file_get_contents(resource_path('js/modules/users/api.ts')));
        $this->assertStringContainsString('export interface Role', (string) file_get_contents(resource_path('js/modules/rbac/types.ts')));
        $this->assertStringContainsString('export function listRoles', (string) file_get_contents(resource_path('js/modules/rbac/api.ts')));

        // Re-installing without --force fails safely
        $this->artisan('mel:sample', ['preset' => 'users'])
            ->assertFailed()
            ->expectsOutputToContain('already exists');

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $registered = $manager->registerProviders();

        $this->assertCount(2, $registered);

        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('permissions'));
        $this->assertTrue(Schema::hasTable('role_permission'));
        $this->assertTrue(Schema::hasTable('user_role'));
        $this->assertTrue(Schema::hasTable('users'));

        // Pre-insert default Laravel DatabaseSeeder user (test@example.com) to confirm zero conflicts
        DB::table('users')->insert([
            'name' => 'Laravel Default User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed OUT OF ORDER (users before rbac), then run full seed twice — must remain idempotent
        $this->artisan('mel:module:seed', ['name' => 'users'])->assertSuccessful();
        $this->artisan('mel:module:seed')->assertSuccessful();
        $this->artisan('mel:module:seed')->assertSuccessful();

        $this->assertSame(2, DB::table('users')->count());
        $this->assertSame(4, DB::table('roles')->count());
        $this->assertSame(8, DB::table('permissions')->count());

        // 1. Separated Frontend Web Views
        $this->get('/users')
            ->assertOk()
            ->assertSee('Users Management')
            ->assertSee('/api/v1/users');

        $this->get('/rbac')
            ->assertOk()
            ->assertSee('Role-Based Access Control')
            ->assertSee('/api/v1/rbac/roles')
            ->assertSee('/api/v1/rbac/permissions');

        // 2. RBAC Backend API
        $this->postJson('/api/v1/rbac/permissions', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $permResponse = $this->postJson('/api/v1/rbac/permissions', [
            'name' => 'Export Reports',
            'slug' => 'reports.export',
            'group' => 'reports',
        ])->assertCreated();

        $permId = $permResponse->json('data.id');
        $this->assertSame('reports.export', $permResponse->json('data.slug'));

        $roleResponse = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'Auditor',
            'slug' => 'auditor',
            'description' => 'Audit and export reports',
            'permission_ids' => [$permId],
        ])->assertCreated();

        $roleId = $roleResponse->json('data.id');
        $this->assertSame('auditor', $roleResponse->json('data.slug'));
        $this->assertSame('reports.export', $roleResponse->json('data.permissions.0.slug'));

        $this->putJson("/api/v1/rbac/roles/{$roleId}", [
            'description' => 'Updated auditor description',
        ])->assertOk()
            ->assertJsonPath('data.description', 'Updated auditor description');

        $this->getJson('/api/v1/rbac/roles?search=Auditor')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'auditor');

        // 3. Users Management Backend API
        $this->postJson('/api/v1/users', [
            'name' => 'Invalid User',
            'email' => 'not-an-email',
            'password' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $createUser = $this->postJson('/api/v1/users', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret1234',
            'status' => 'active',
            'role_ids' => [$roleId],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Jane Doe')
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.roles.0.slug', 'auditor')
            ->assertJsonMissingPath('data.password');

        $userId = $createUser->json('data.id');

        $this->getJson('/api/v1/users?search=Jane')
            ->assertOk()
            ->assertJsonPath('data.0.email', 'jane@example.com');

        $this->patchJson("/api/v1/users/{$userId}", [
            'name' => 'Jane Updated',
            'status' => 'inactive',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Jane Updated')
            ->assertJsonPath('data.status', 'inactive');

        // 4. RBAC Gates, UserPolicy, and Route Middleware
        $userModelClass = 'Modules\\Users\\Models\\User';
        $jane = $userModelClass::query()->findOrFail($userId);
        $superAdmin = $userModelClass::query()->where('email', 'superadmin@example.com')->firstOrFail();

        $this->assertTrue($jane->hasRole('auditor'));
        $this->assertTrue($jane->hasPermission('reports.export'));
        $this->assertFalse($jane->hasPermission('users.delete'));

        $this->assertTrue(Gate::forUser($jane)->allows('reports.export'));
        $this->assertFalse(Gate::forUser($jane)->allows('users.delete'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('users.delete'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $jane));
        $this->assertFalse(Gate::forUser($jane)->allows('delete', $superAdmin));

        Route::middleware(['role:auditor'])->get('/_test/role-protected', static fn () => response()->json(['ok' => true]));
        Route::middleware(['permission:users.delete'])->get('/_test/perm-protected', static fn () => response()->json(['ok' => true]));

        $this->actingAs($jane)->getJson('/_test/role-protected')->assertOk();
        $this->actingAs($jane)->getJson('/_test/perm-protected')->assertForbidden();
        $this->actingAs($superAdmin)->getJson('/_test/perm-protected')->assertOk();

        // 5. Sync roles via Users API & RBAC API, then delete user and role
        $this->postJson("/api/v1/users/{$userId}/roles", ['role_ids' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data.roles');

        $this->postJson("/api/v1/rbac/users/{$userId}/roles", ['role_ids' => [$roleId]])
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/v1/users/{$userId}")->assertNoContent();
        $this->deleteJson("/api/v1/rbac/roles/{$roleId}")->assertNoContent();
        $this->deleteJson("/api/v1/rbac/permissions/{$permId}")->assertNoContent();

        // 6. Production safeguard on mel:module:seed
        $this->app['env'] = 'production';
        $this->artisan('mel:module:seed')
            ->assertFailed()
            ->expectsOutputToContain('without the --force option');
    }
}
