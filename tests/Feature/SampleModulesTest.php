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

    public function test_auth_users_rbac_and_simple_light_breeze_style_ui_end_to_end(): void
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

        // 1. Auth protection: guests are redirected to /login for all protected pages
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/analytics')->assertRedirect('/login');
        $this->get('/admin/frontend/homepage')->assertRedirect('/login');
        $this->get('/admin/frontend/about')->assertRedirect('/login');
        $this->get('/admin/frontend/contact')->assertRedirect('/login');
        $this->get('/admin/frontend/blog')->assertRedirect('/login');
        $this->get('/admin/frontend/blog-details')->assertRedirect('/login');
        $this->get('/admin/apps/profile')->assertRedirect('/login');
        $this->get('/admin/apps/invoice')->assertRedirect('/login');
        $this->get('/admin/apps/notes')->assertRedirect('/login');
        $this->get('/admin/pages/pricing')->assertRedirect('/login');
        $this->get('/admin/pages/faq')->assertRedirect('/login');
        $this->get('/admin/pages/account-settings')->assertRedirect('/login');
        $this->get('/admin/components')->assertRedirect('/login');
        $this->get('/admin/ui/buttons')->assertRedirect('/login');
        $this->get('/admin/ui/alerts')->assertRedirect('/login');
        $this->get('/admin/ui/cards')->assertRedirect('/login');
        $this->get('/admin/ui/forms')->assertRedirect('/login');
        $this->get('/admin/ui/typography')->assertRedirect('/login');
        $this->get('/admin/ui/icons')->assertRedirect('/login');
        $this->get('/admin/sample-page')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
        $this->get('/rbac')->assertRedirect('/login');

        // Guests can view /login and /register (Modernize Pro Bootstrap 5 template, Plus Jakarta Sans)
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign In')
            ->assertSee('Plus Jakarta Sans')
            ->assertDontSee('auth-dark-switch');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Sign Up');

        // Sign in via session-backed web POST /login -> unlocks dashboard & admin pages
        $this->postJson('/login', [
            'email' => 'superadmin@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('data.email', 'superadmin@example.com');

        // Authenticated user visiting /login is redirected away to /dashboard
        $this->get('/login')->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Plus Jakarta Sans')
            ->assertSee('#5E9C4B')
            ->assertSee('left-sidebar')
            ->assertSee('fixed-profile')
            ->assertSee('quickSearchModal')
            ->assertSee('Top Collectibles')
            ->assertSee('My Wallets')
            ->assertSee('Top NFT')
            ->assertSee('The Cat X Takaish')
            ->assertSee('Recent Transactions')
            ->assertSee('Trending Creator')
            ->assertSee('Recent History')
            ->assertSee('Quantum Ape')
            ->assertDontSee('Use dark mode')
            ->assertDontSee('Mel Bootstrap Admin');

        $this->get('/admin/analytics')
            ->assertOk()
            ->assertSee('Sales Overview')
            ->assertSee('Yearly Breakup')
            ->assertSee('Monthly Earnings')
            ->assertSee('Top Performers')
            ->assertSee('Boat Headphone')
            ->assertSee('ApexCharts');

        $this->get('/admin/frontend/homepage')
            ->assertOk()
            ->assertSee('Frontend page')
            ->assertSee('sidebar-item selected')
            ->assertSee('Homepage');

        $this->get('/admin/frontend/about')
            ->assertOk()
            ->assertSee('About Us')
            ->assertSee('Leadership Team');

        $this->get('/admin/frontend/contact')
            ->assertOk()
            ->assertSee('Contact Us')
            ->assertSee('Send a Message');

        $this->get('/admin/frontend/blog')
            ->assertOk()
            ->assertSee('Blog')
            ->assertSee('Scaling Laravel modular monoliths');

        $this->get('/admin/frontend/blog-details')
            ->assertOk()
            ->assertSee('Blog Details')
            ->assertSee('Why a Modular Monolith Works');

        $this->get('/admin/apps/profile')
            ->assertOk()
            ->assertSee('User Profile')
            ->assertSee('Introduction');

        $this->get('/admin/apps/invoice')
            ->assertOk()
            ->assertSee('INVOICE')
            ->assertSee('James Anderson');

        $this->get('/admin/apps/notes')
            ->assertOk()
            ->assertSee('All Notes')
            ->assertSee('Add Notes');

        $this->get('/admin/pages/pricing')
            ->assertOk()
            ->assertSee('SILVER')
            ->assertSee('BRONZE')
            ->assertSee('GOLD');

        $this->get('/admin/pages/faq')
            ->assertOk()
            ->assertSee('Frequently asked questions')
            ->assertSee('Still have questions');

        $this->get('/admin/pages/account-settings')
            ->assertOk()
            ->assertSee('Account Setting')
            ->assertSee('Personal Details');

        $this->get('/admin/ui/buttons')
            ->assertOk()
            ->assertSee('Buttons')
            ->assertSee('Outline buttons');

        $this->get('/admin/ui/alerts')
            ->assertOk()
            ->assertSee('Alerts')
            ->assertSee('alert-primary');

        $this->get('/admin/ui/cards')
            ->assertOk()
            ->assertSee('Header and footer')
            ->assertSee('Card title');

        $this->get('/admin/ui/forms')
            ->assertOk()
            ->assertSee('Forms')
            ->assertSee('Disabled forms');

        $this->get('/admin/ui/typography')
            ->assertOk()
            ->assertSee('Headings')
            ->assertSee('Inline text elements');

        $this->get('/admin/ui/icons')
            ->assertOk()
            ->assertSee('Tabler Icons')
            ->assertSee('ti-layout-dashboard');

        $this->get('/admin/sample-page')
            ->assertOk()
            ->assertSee('Sample Page');

        $this->get('/admin/components')
            ->assertOk()
            ->assertSee('Components')
            ->assertSee('Open Modal')
            ->assertDontSee('Use dark mode');

        $this->get('/users')
            ->assertOk()
            ->assertSee('Users List')
            ->assertSee('deleteUserModal')
            ->assertSee('Confirm Delete')
            ->assertSee('btn-danger')
            ->assertDontSee('btn-outline-danger')
            ->assertSee('/api/v1/users');

        $this->get('/rbac')
            ->assertOk()
            ->assertSee('Roles &amp; Permissions', false)
            ->assertSee('deleteRbacModal')
            ->assertSee('Confirm Delete')
            ->assertSee('btn-danger')
            ->assertDontSee('btn-outline-danger')
            ->assertSee('/api/v1/rbac/roles');

        // Logging out revokes dashboard access again
        $this->postJson('/logout')->assertNoContent();
        $this->get('/dashboard')->assertRedirect('/login');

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
