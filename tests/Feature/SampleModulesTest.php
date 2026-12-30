<?php

namespace Mel\ModularInstaller\Tests\Feature;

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

    public function test_users_and_rbac_sample_modules_end_to_end_api_frontend_services_and_authorization(): void
    {
        // Install both built-in sample modules (modules/rbac and modules/users)
        $this->artisan('mel:sample', ['--all' => true])
            ->assertSuccessful();

        $this->assertDirectoryExists($this->tempModulesPath . '/rbac');
        $this->assertDirectoryExists($this->tempModulesPath . '/users');

        // Re-installing without --force fails safely
        $this->artisan('mel:sample', ['preset' => 'users'])
            ->assertFailed()
            ->expectsOutputToContain('already exists');

        // Register providers and run migrations + seeders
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

        // Run module seeders autoloaded from database/seeders
        $this->artisan('db:seed', ['--class' => 'Modules\\Rbac\\Database\\Seeders\\RbacModuleSeeder'])
            ->assertSuccessful();
        $this->artisan('db:seed', ['--class' => 'Modules\\Users\\Database\\Seeders\\UsersModuleSeeder'])
            ->assertSuccessful();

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

        // 2. RBAC Backend API (Permissions + Roles + FormRequest validation + JsonResource)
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

        // 3. Users Management Backend API (CRUD + FormRequest + UserResource + Service + Role Sync)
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

        // 4. RBAC Gates, UserPolicy, and Route Middleware (`role` and `permission`)
        $userModelClass = 'Modules\\Users\\Models\\User';
        $jane = $userModelClass::query()->findOrFail($userId);
        $superAdmin = $userModelClass::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertTrue($jane->hasRole('auditor'));
        $this->assertTrue($jane->hasPermission('reports.export'));
        $this->assertFalse($jane->hasPermission('users.delete'));

        $this->assertTrue(Gate::forUser($jane)->allows('reports.export'));
        $this->assertFalse(Gate::forUser($jane)->allows('users.delete'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('users.delete'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $jane));
        $this->assertFalse(Gate::forUser($jane)->allows('delete', $superAdmin));

        // Verify `role` and `permission` middleware aliases registered by RbacServiceProvider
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
    }
}
