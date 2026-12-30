# Mel Modular Installer

A Laravel package for building **modular monolith** applications with
Artisan commands following clean Laravel conventions. Backend modules live
directly in lowercase `modules/{slug}/` (with **no redundant `app/` or
`resources/` folder inside modules**), while Frontend views and JS live in
Laravel's default `resources/` directory (`resources/views/modules/` and
`resources/js/modules/`).

> **Project status:** Early development / MVP (`v0.3.0`). Review the
> implementation and run the test suite in your target Laravel version
> before using it in production.

## Features

-   Clean backend modules directly under lowercase `modules/{slug}/`
    (`Http/`, `Models/`, `Policies/`, `Providers/`, `Services/`,
    `database/`, `routes/`, `module.json` — no nested `app/` or
    `resources/`).
-   True Frontend / Backend separation: frontend Blade views and JS API
    clients are generated in Laravel's default `resources/views/modules/`
    and `resources/js/modules/`.
-   Scaffolds **Services**, **Form Requests**, **Eloquent API Resources**,
    **Policies**, **Middleware**, and idempotent **Module Seeders** out of
    the box.
-   Built-in **Users Management** (`modules/users`) and **Role-Based
    Access Control** (`modules/rbac`) sample modules via `mel:sample` or
    `mel:install --with-samples`.
-   Non-conflicting, idempotent module seeders (`php artisan
    mel:module:seed`) that never collide with Laravel's `DatabaseSeeder`
    or duplicate records on re-runs.
-   Automatic `module.json` discovery and `Modules\*` PSR-4 autoloading.
-   Deployment preparation command (`mel:deploy`) with production
    safeguards.

## Requirements

-   PHP 8.3 or later
-   Composer 2
-   Laravel 12 or 13
-   A database supported by your Laravel application (for example, MySQL
    or SQLite)

## Installation

Install the package through Composer:

```bash
composer require mel/modular-installer
```

Initialize the modular architecture:

```bash
php artisan mel:install
```

Or initialize **and** install the sample Users Management + RBAC modules
in one step:

```bash
php artisan mel:install --with-samples
php artisan migrate
php artisan mel:module:seed
```

## Quick start

Generate a new module (folders are always lowercase kebab-case under
`modules/`, while PHP namespaces stay PSR-4 StudlyCase):

```bash
php artisan mel:module orders
php artisan mel:module user-profiles
```

Install built-in sample modules at any time:

```bash
php artisan mel:sample           # installs both rbac and users
php artisan mel:sample rbac      # installs modules/rbac only
php artisan mel:sample users     # installs modules/users only
```

Run idempotent, non-conflicting module seeders:

```bash
php artisan mel:module:seed         # seeds all enabled modules
php artisan mel:module:seed rbac    # seeds only modules/rbac
php artisan mel:module:seed users   # seeds only modules/users
```

List, enable, or disable modules:

```bash
php artisan mel:module:list
php artisan mel:module:disable orders
php artisan mel:module:enable orders
```

## Generated structure (Backend vs Frontend separation)

Running `php artisan mel:module user-profiles` generates backend code
directly in `modules/user-profiles/` and frontend assets in Laravel's
default `resources/` directory:

```text
modules/
└── user-profiles/
    ├── Http/
    │   ├── Controllers/
    │   │   ├── Api/
    │   │   │   └── UserProfileController.php
    │   │   └── Web/
    │   │       └── UserProfilePageController.php
    │   ├── Middleware/
    │   ├── Requests/
    │   │   └── StoreUserProfileRequest.php
    │   └── Resources/
    │       └── UserProfileResource.php
    ├── Models/
    ├── Policies/
    ├── Providers/
    │   └── UserProfilesServiceProvider.php
    ├── Services/
    │   └── UserProfileService.php
    ├── database/
    │   ├── factories/
    │   ├── migrations/
    │   └── seeders/
    │       └── UserProfilesModuleSeeder.php
    ├── routes/
    │   ├── api.php
    │   └── web.php
    └── module.json

resources/                                  # Default Laravel frontend folder
├── js/
│   └── modules/
│       └── user-profiles.js
└── views/
    └── modules/
        └── user-profiles/
            └── index.blade.php
```

### Module manifest

Each module has a `module.json` file:

```json
{
    "name": "UserProfiles",
    "slug": "user-profiles",
    "description": "UserProfiles module",
    "version": "1.0.0",
    "enabled": true,
    "provider": "Modules\\UserProfiles\\Providers\\UserProfilesServiceProvider",
    "dependencies": []
}
```

## Built-in sample modules

### 1. Role-Based Access Control (`modules/rbac`)

-   **Tables**: `roles`, `permissions`, `role_permission`, `user_role`
-   **Models & Trait**: `Role`, `Permission`, and `HasRoles` (reusable on
    `App\Models\User`)
-   **Services**: `RoleService`, `PermissionService`
-   **Form Requests & Resources**: `StoreRoleRequest`, `UpdateRoleRequest`,
    `SyncRolePermissionsRequest`, `StorePermissionRequest`,
    `AssignUserRolesRequest`, `RoleResource`, `PermissionResource`
-   **Middleware aliases** (auto-registered): `role:admin,super-admin` and
    `permission:users.delete`
-   **Laravel Gate integration**: `Gate::before` automatically grants
    `super-admin` and resolves permission slugs via `$user->hasPermission()`
-   **Non-conflicting seeder**: `RbacModuleSeeder` uses `firstOrCreate` +
    `syncWithoutDetaching` (safe to run repeatedly without truncating or
    touching custom roles)
-   **Backend API endpoints** (`/api/v1/rbac/...`):
    -   `GET|POST /api/v1/rbac/roles`, `GET|PUT|DELETE /api/v1/rbac/roles/{role}`
    -   `POST /api/v1/rbac/roles/{role}/permissions`
    -   `GET|POST /api/v1/rbac/permissions`, `DELETE /api/v1/rbac/permissions/{permission}`
    -   `POST /api/v1/rbac/users/{userId}/roles`
-   **Frontend**: `resources/views/modules/rbac/index.blade.php` + `resources/js/modules/rbac.js` (`GET /rbac`)

### 2. Users Management (`modules/users`)

-   **Model & Policy**: `User` (adds `status` column safely to existing
    `users` table), `UserPolicy` (registered via `Gate::policy`)
-   **Service**: `UserService` (paginated search/status filtering,
    transactional create/update/delete, role syncing)
-   **Form Requests & Resource**: `StoreUserRequest`, `UpdateUserRequest`,
    `SyncUserRolesRequest`, `UserResource`
-   **Non-conflicting seeder**: `UsersModuleSeeder` seeds
    `superadmin@example.com` (configurable via `MEL_ADMIN_EMAIL` /
    `MEL_ADMIN_PASSWORD`) using `firstOrCreate` + `syncWithoutDetaching`
    so it never conflicts with Laravel's default `DatabaseSeeder`
    (`test@example.com`), runs safely in any order (even before
    `RbacModuleSeeder`), and never duplicates rows
-   **Backend API endpoints** (`/api/v1/users/...`):
    -   `GET|POST /api/v1/users`, `GET|PUT|PATCH|DELETE /api/v1/users/{user}`
    -   `POST /api/v1/users/{user}/roles`
-   **Frontend**: `resources/views/modules/users/index.blade.php` + `resources/js/modules/users.js` (`GET /users`)

## Configuration

Publish the package configuration:

```bash
php artisan vendor:publish --tag=modular-config
```

This creates `config/modular.php`:

```php
<?php

return [
    'modules_path' => base_path('modules'),
    'frontend_views_path' => resource_path('views/modules'),
    'frontend_js_path' => resource_path('js/modules'),
    'namespace' => 'Modules',
    'auto_discover' => true,
    'api_prefix' => 'api/v1',
    'api_middleware' => ['api'],
    'web_middleware' => ['web'],
    'modules' => [],
];
```

## Artisan commands

| Command | Description |
| --- | --- |
| `php artisan mel:install` | Initialize `modules/` and publish `config/modular.php`. |
| `php artisan mel:install --with-samples` | Initialize and install both `rbac` and `users` sample modules. |
| `php artisan mel:module {name}` | Generate a backend module in `modules/{slug}/` and frontend files in `resources/`. |
| `php artisan mel:sample [preset]` | Install built-in sample modules (`users`, `rbac`, or `--all`). |
| `php artisan mel:module:list` | List discovered modules, folders, status, and providers. |
| `php artisan mel:module:enable {name}` | Enable a module by name or folder slug. |
| `php artisan mel:module:disable {name}` | Disable a module by name or folder slug. |
| `php artisan mel:module:seed [name]` | Run non-conflicting, idempotent module seeders (`--force` in production). |
| `php artisan mel:deploy` | Run deployment-preparation tasks (`optimize:clear`, manifest check, `optimize`). |
| `php artisan mel:deploy --migrate` | Prepare deployment and run migrations. |
| `php artisan mel:deploy --migrate --force` | Run migrations with Laravel's production `--force` safeguard. |

## Testing

Run the package test suite:

```bash
composer test
```

## License

Mel Modular Installer is open-sourced software licensed under the [MIT license](LICENSE).

## Links

-   GitHub: `https://github.com/melemmel/mel-modular-installer`
-   Packagist: `https://packagist.org/packages/mel/modular-installer`
