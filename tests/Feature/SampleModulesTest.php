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

    public function test_auth_users_rbac_and_white_labeled_admin_dashboard_end_to_end(): void
    {
        $this->artisan('mel:sample', ['--all' => true])
            ->assertSuccessful();

        $parentDirs = array_map('basename', glob($this->tempModulesPath . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: []);
        $this->assertContains('Auth', $parentDirs);
        $this->assertContains('Rbac', $parentDirs);
        $this->assertContains('Users', $parentDirs);

        foreach (['Auth', 'Rbac', 'Users'] as $folder) {
            $moduleRoot = $this->tempModulesPath . "/{$folder}";
            $this->assertDirectoryExists($moduleRoot);
            $this->assertDirectoryDoesNotExist($moduleRoot . '/app');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Http');
            $this->assertDirectoryDoesNotExist($moduleRoot . '/Resources/views');
            $this->assertDirectoryExists($moduleRoot . '/Controllers/Api');
            $this->assertDirectoryExists($moduleRoot . '/Controllers/Web');
            $this->assertDirectoryExists($moduleRoot . '/Requests');
            $this->assertDirectoryExists($moduleRoot . '/Resources');
            $this->assertDirectoryExists($moduleRoot . '/Services');
            $this->assertDirectoryExists($moduleRoot . '/Routes');
        }

        foreach (['Rbac', 'Users'] as $folder) {
            $dirs = array_map('basename', glob($this->tempModulesPath . "/{$folder}/*", GLOB_ONLYDIR) ?: []);
            $this->assertContains('Database', $dirs);
            $this->assertNotContains('database', $dirs);
        }

        $this->assertFileExists(resource_path('css/admin.css'));
        $this->assertFileExists(resource_path('js/admin.ts'));
        $this->assertFileExists(resource_path('js/modules/shared/http.ts'));
        $this->assertFileExists(resource_path('js/modules/auth/api.ts'));
        $this->assertFileExists(resource_path('js/modules/rbac/api.ts'));
        $this->assertFileExists(resource_path('js/modules/users/api.ts'));

        $this->artisan('mel:sample', ['preset' => 'users'])
            ->assertFailed()
            ->expectsOutputToContain('already exists');

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);
        $registered = $manager->registerProviders();

        $this->assertCount(3, $registered);

        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasTable('roles'));
        $this->assertTrue(Schema::hasTable('permissions'));
        $this->assertTrue(Schema::hasTable('role_permission'));
        $this->assertTrue(Schema::hasTable('user_role'));
        $this->assertTrue(Schema::hasTable('users'));

        DB::table('users')->insert([
            'name' => 'Laravel Default User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('mel:module:seed', ['name' => 'Users'])->assertSuccessful();
        $this->artisan('mel:module:seed')->assertSuccessful();
        $this->artisan('mel:module:seed')->assertSuccessful();

        $this->assertSame(2, DB::table('users')->count());
        $this->assertSame(4, DB::table('roles')->count());
        $this->assertSame(8, DB::table('permissions')->count());

        // 1. White-labeled CoolAdmin-style Dashboard & Pages (must use config('app.name') = 'Workspace', NOT 'Mel')
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Active projects')
            ->assertSee('Upcoming deadlines')
            ->assertSee('Recent activity')
            ->assertSee('Team availability')
            ->assertDontSee('Mel Bootstrap Admin');

        $this->get('/admin/components')
            ->assertOk()
            ->assertSee('UI Components')
            ->assertSee('Offcanvas')
            ->assertDontSee('Mel Bootstrap Admin');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee('/api/v1/auth/login')
            ->assertDontSee('Mel Bootstrap Admin');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Create account')
            ->assertSee('/api/v1/auth/register')
            ->assertDontSee('Mel Bootstrap Admin');

        $this->get('/users')
            ->assertOk()
            ->assertSee('Users Directory')
            ->assertSee('/api/v1/users');

        $this->get('/rbac')
            ->assertOk()
            ->assertSee('Roles &amp; Permissions', false)
            ->assertSee('/api/v1/rbac/roles');

        // 2. Authentication API
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'New Member',
            'email' => 'member@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'member@example.com')
            ->assertJsonPath('data.roles.0.slug', 'viewer');

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'member@example.com');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'superadmin@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'superadmin@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.email', 'superadmin@example.com')
            ->assertJsonPath('data.roles.0.slug', 'super-admin');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        // 3. RBAC API + Users API + Middleware & Policy
        $permResponse = $this->postJson('/api/v1/rbac/permissions', [
            'name' => 'Export Reports',
            'slug' => 'reports.export',
            'group' => 'reports',
        ])->assertCreated();

        $permId = $permResponse->json('data.id');

        $roleResponse = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'Auditor',
            'slug' => 'auditor',
            'description' => 'Audit and export reports',
            'permission_ids' => [$permId],
        ])->assertCreated();

        $roleId = $roleResponse->json('data.id');

        $createUser = $this->postJson('/api/v1/users', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret1234',
            'status' => 'active',
            'role_ids' => [$roleId],
        ])->assertCreated()
            ->assertJsonPath('data.roles.0.slug', 'auditor')
            ->assertJsonMissingPath('data.password');

        $userId = $createUser->json('data.id');

        $userModelClass = 'Modules\\Users\\Models\\User';
        $jane = $userModelClass::query()->findOrFail($userId);
        $superAdmin = $userModelClass::query()->where('email', 'superadmin@example.com')->firstOrFail();

        $this->assertTrue(Gate::forUser($jane)->allows('reports.export'));
        $this->assertFalse(Gate::forUser($jane)->allows('users.delete'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $jane));

        Route::middleware(['role:auditor'])->get('/_test/role-protected', static fn () => response()->json(['ok' => true]));
        Route::middleware(['permission:users.delete'])->get('/_test/perm-protected', static fn () => response()->json(['ok' => true]));

        $this->actingAs($jane)->getJson('/_test/role-protected')->assertOk();
        $this->actingAs($jane)->getJson('/_test/perm-protected')->assertForbidden();
        $this->actingAs($superAdmin)->getJson('/_test/perm-protected')->assertOk();

        $this->deleteJson("/api/v1/users/{$userId}")->assertNoContent();
        $this->deleteJson("/api/v1/rbac/roles/{$roleId}")->assertNoContent();
        $this->deleteJson("/api/v1/rbac/permissions/{$permId}")->assertNoContent();

        $this->app['env'] = 'production';
        $this->artisan('mel:module:seed')
            ->assertFailed()
            ->expectsOutputToContain('without the --force option');
    }
}
