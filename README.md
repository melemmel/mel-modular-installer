# Mel Modular Installer

A Laravel package for building **modular monolith** applications with
Artisan commands following official Laravel directory and architecture
conventions. Mel Modular Installer uses lowercase `modules/` directories,
separates **Backend JSON APIs** from **Frontend Web views**, and scaffolds
**Services**, **Form Requests**, **API Resources**, **Policies**, and
**Middleware** out of the box—plus ready-to-use **Users Management** and
**Role-Based Access Control (RBAC)** sample modules.

> **Project status:** Early development / MVP (`v0.2.0`). Review the
> implementation and run the test suite in your target Laravel version
> before using it in production.

## Features

-   Initialize a lowercase `modules/` directory in an existing Laravel
    application (matching Laravel's `app/`, `config/`, `database/`,
    `resources/`, `routes/` convention).
-   Generate Laravel-docs-aligned modules with separated **Backend API**
    (`app/Http/Controllers/Api`, `routes/api.php`) and **Frontend Web**
    (`app/Http/Controllers/Web`, `resources/views`, `resources/js`,
    `routes/web.php`) layers.
-   Include **Services**, **Form Requests**, **Eloquent API Resources**,
    **Policies**, and **Middleware** directories in every module.
-   Install built-in **Users Management** (`modules/users`) and
    **Role-Based Access Control** (`modules/rbac`) sample modules with a
    single Artisan command.
-   Discover modules automatically through their `module.json` manifests
    and autoload `Modules\*` namespaces without manual setup.
-   Enable, disable, and list registered modules.
-   Provide a deployment-preparation command (`mel:deploy`) with
    production safeguards.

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
php artisan db:seed --class="Modules\Rbac\Database\Seeders\RbacModuleSeeder"
php artisan db:seed --class="Modules\Users\Database\Seeders\UsersModuleSeeder"
```

## Quick start

Generate a new module (folder names are always normalized to lowercase
kebab-case under `modules/`, while PHP namespaces stay PSR-4 StudlyCase):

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

List, enable, or disable modules:

```bash
php artisan mel:module:list
php artisan mel:module:disable orders
php artisan mel:module:enable orders
```

## Generated module structure (Laravel docs layout)

Running `php artisan mel:module user-profiles` generates:

```text
modules/
└── user-profiles/
    ├── app/
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   │   ├── Api/
    │   │   │   │   └── UserProfileController.php
    │   │   │   └── Web/
    │   │   │       └── UserProfilePageController.php
    │   │   ├── Middleware/
    │   │   ├── Requests/
    │   │   │   └── StoreUserProfileRequest.php
    │   │   └── Resources/
    │   │       └── UserProfileResource.php
    │   ├── Models/
    │   ├── Policies/
    │   ├── Providers/
    │   │   └── UserProfilesServiceProvider.php
    │   └── Services/
    │       └── UserProfileService.php
    ├── database/
    │   ├── factories/
    │   ├── migrations/
    │   └── seeders/
    ├── resources/
    │   ├── js/
    │   │   └── user-profiles.js
    │   └── views/
    │       └── index.blade.php
    ├── routes/
    │   ├── api.php
    │   └── web.php
    └── module.json
```

### Frontend & Backend separation

-   **Backend API** (`routes/api.php`): Loaded automatically with the
    configured `api_middleware` (`['api']`) and `api_prefix` (`api/v1`),
    backed by `Http/Controllers/Api`, `Http/Requests` (Form Requests),
    `Http/Resources` (Eloquent API Resources), and `Services`.
-   **Frontend Web** (`routes/web.php`): Loaded automatically with the
    configured `web_middleware` (`['web']`), serving decoupled views
    (`resources/views`) and JS API client modules (`resources/js`) that
    consume the JSON API endpoints.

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

Provides a complete, clean RBAC module following Laravel Authorization
conventions:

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
-   **Backend API endpoints** (`/api/v1/rbac/...`):
    -   `GET|POST /api/v1/rbac/roles`, `GET|PUT|DELETE /api/v1/rbac/roles/{role}`
    -   `POST /api/v1/rbac/roles/{role}/permissions`
    -   `GET|POST /api/v1/rbac/permissions`, `DELETE /api/v1/rbac/permissions/{permission}`
    -   `POST /api/v1/rbac/users/{userId}/roles`
-   **Frontend Web view**: `GET /rbac` (`resources/views/index.blade.php` + `resources/js/rbac.js`)

### 2. Users Management (`modules/users`)

Provides a clean CRUD Users Management module that works standalone or
integrated with `modules/rbac`:

-   **Model & Policy**: `User` (with `status` column and RBAC helpers),
    `UserPolicy` (registered via `Gate::policy`)
-   **Service**: `UserService` (paginated search/status filtering,
    transactional create/update/delete, role syncing)
-   **Form Requests & Resource**: `StoreUserRequest`, `UpdateUserRequest`,
    `SyncUserRolesRequest`, `UserResource`
-   **Backend API endpoints** (`/api/v1/users/...`):
    -   `GET|POST /api/v1/users`, `GET|PUT|PATCH|DELETE /api/v1/users/{user}`
    -   `POST /api/v1/users/{user}/roles`
-   **Frontend Web view**: `GET /users` (`resources/views/index.blade.php` + `resources/js/users.js`)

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
    'namespace' => 'Modules',
    'auto_discover' => true,
    'api_prefix' => 'api/v1',
    'api_middleware' => ['api'],
    'web_middleware' => ['web'],
    'modules' => [],
];
```

| Option | Description |
| --- | --- |
| `modules_path` | Lowercase directory containing application modules (`base_path('modules')`). |
| `namespace` | Base PSR-4 namespace for modules (`Modules`). |
| `auto_discover` | Enables automatic module discovery and provider registration. |
| `api_prefix` | URL prefix applied to module `routes/api.php` files (`api/v1`). |
| `api_middleware` | Middleware group applied to module API routes (`['api']`). |
| `web_middleware` | Middleware group applied to module web routes (`['web']`). |
| `modules` | Optional per-module overrides (e.g. `['users' => ['enabled' => false]]`). |

## Artisan commands

| Command | Description |
| --- | --- |
| `php artisan mel:install` | Initialize `modules/` and publish `config/modular.php`. |
| `php artisan mel:install --with-samples` | Initialize and install both `rbac` and `users` sample modules. |
| `php artisan mel:module {name}` | Generate a new module in lowercase `modules/{slug}/`. |
| `php artisan mel:sample [preset]` | Install built-in sample modules (`users`, `rbac`, or `--all`). |
| `php artisan mel:module:list` | List discovered modules, folders, status, and providers. |
| `php artisan mel:module:enable {name}` | Enable a module by name or folder slug. |
| `php artisan mel:module:disable {name}` | Disable a module by name or folder slug. |
| `php artisan mel:deploy` | Run deployment-preparation tasks (`optimize:clear`, manifest check, `optimize`). |
| `php artisan mel:deploy --migrate` | Prepare deployment and run migrations. |
| `php artisan mel:deploy --migrate --force` | Run migrations with Laravel's production `--force` safeguard. |

## Testing

Run the package test suite:

```bash
composer test
```

## Roadmap

-   [x] Automated package test suite
-   [x] Separated backend API & frontend module scaffolding with Services, Form Requests, and Resources
-   [x] Built-in Users Management and RBAC sample modules
-   [ ] Module dependency validation and ordering
-   [ ] Module-specific migration and seeder commands
-   [ ] Module removal command with confirmation
-   [ ] Deployment failure handling and rollback strategy

## License

Mel Modular Installer is open-sourced software licensed under the [MIT license](LICENSE).

## Links

-   GitHub: `https://github.com/melemmel/mel-modular-installer`
-   Packagist: `https://packagist.org/packages/mel/modular-installer`
