# Mel Modular Installer

A Laravel package for building **modular monolith** applications with
Artisan commands. Backend modules live cleanly in lowercase
`modules/{slug}/` (**no redundant `app/`, `Http/`, or frontend
`resources/` folders inside modules**), while the **TypeScript + Blade
frontend** lives in Laravel's default `resources/` directory
(`resources/js/modules/` and `resources/views/modules/`).

## Features

-   Flat, clean backend modules directly under lowercase `modules/{slug}/`
    (`Controllers/Api`, `Controllers/Web`, `Middleware`, `Requests`,
    `Resources`, `Models`, `Policies`, `Providers`, `Services`,
    `database/`, `routes/`, `module.json`).
-   Separated **TypeScript frontend** in Laravel's default
    `resources/js/modules/` (`shared/http.ts`, `{slug}/types.ts`,
    `{slug}/api.ts`, `{slug}/index.ts`) and Blade views in
    `resources/views/modules/{slug}/`.
-   Built-in **Users Management** (`modules/users`) and **Role-Based
    Access Control** (`modules/rbac`) sample modules via `mel:sample` or
    `mel:install --with-samples`.
-   Non-conflicting, idempotent module seeders (`php artisan
    mel:module:seed`) that never collide with Laravel's `DatabaseSeeder`
    or duplicate records on repeated runs.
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

Generate a new module (folder names are always lowercase kebab-case under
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

## Generated structure (Backend vs TypeScript Frontend)

Running `php artisan mel:module user-profiles` generates flat backend
code in `modules/user-profiles/` and TypeScript + Blade frontend files in
Laravel's default `resources/` directory:

```text
modules/
└── user-profiles/
    ├── Controllers/
    │   ├── Api/
    │   │   └── UserProfileController.php
    │   └── Web/
    │       └── UserProfilePageController.php
    ├── Middleware/
    ├── Models/
    ├── Policies/
    ├── Providers/
    │   └── UserProfilesServiceProvider.php
    ├── Requests/
    │   └── StoreUserProfileRequest.php
    ├── Resources/
    │   └── UserProfileResource.php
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
│       ├── shared/
│       │   └── http.ts                     # Typed fetch wrapper, CSRF, pagination & errors
│       └── user-profiles/
│           ├── types.ts                    # TypeScript interfaces
│           ├── api.ts                      # Typed API client functions
│           └── index.ts                    # Barrel export
└── views/
    └── modules/
        └── user-profiles/
            └── index.blade.php
```

### Using the TypeScript frontend

Import typed module APIs directly in React, Vue, Inertia, or vanilla
TypeScript inside `resources/js/`:

```ts
import { listUsers, createUser, type User } from './modules/users';
import { listRoles, assignUserRoles } from './modules/rbac';

const page = await listUsers({ status: 'active', search: 'jane' });
const users: User[] = page.data;

const roles = await listRoles();
await assignUserRoles(users[0].id, { role_ids: [roles.data[0].id] });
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
-   **Requests & Resources**: `StoreRoleRequest`, `UpdateRoleRequest`,
    `SyncRolePermissionsRequest`, `StorePermissionRequest`,
    `AssignUserRolesRequest`, `RoleResource`, `PermissionResource`
-   **Middleware aliases** (auto-registered): `role:admin,super-admin` and
    `permission:users.delete`
-   **Laravel Gate integration**: `Gate::before` automatically grants
    `super-admin` and resolves permission slugs via `$user->hasPermission()`
-   **Non-conflicting seeder**: `RbacModuleSeeder` uses `firstOrCreate` +
    `syncWithoutDetaching`
-   **Backend API** (`/api/v1/rbac/...`):
    -   `GET|POST /api/v1/rbac/roles`, `GET|PUT|DELETE /api/v1/rbac/roles/{role}`
    -   `POST /api/v1/rbac/roles/{role}/permissions`
    -   `GET|POST /api/v1/rbac/permissions`, `DELETE /api/v1/rbac/permissions/{permission}`
    -   `POST /api/v1/rbac/users/{userId}/roles`
-   **TypeScript Frontend**: `resources/js/modules/rbac/{types.ts,api.ts,index.ts}` + `resources/views/modules/rbac/index.blade.php` (`GET /rbac`)

### 2. Users Management (`modules/users`)

-   **Model & Policy**: `User` (adds `status` column safely to existing
    `users` table), `UserPolicy` (registered via `Gate::policy`)
-   **Service**: `UserService` (paginated search/status filtering,
    transactional create/update/delete, role syncing)
-   **Requests & Resource**: `StoreUserRequest`, `UpdateUserRequest`,
    `SyncUserRolesRequest`, `UserResource`
-   **Non-conflicting seeder**: `UsersModuleSeeder` seeds
    `superadmin@example.com` (configurable via `MEL_ADMIN_EMAIL` /
    `MEL_ADMIN_PASSWORD`) using `firstOrCreate` + `syncWithoutDetaching`,
    coexisting cleanly with Laravel's `DatabaseSeeder` (`test@example.com`)
-   **Backend API** (`/api/v1/users/...`):
    -   `GET|POST /api/v1/users`, `GET|PUT|PATCH|DELETE /api/v1/users/{user}`
    -   `POST /api/v1/users/{user}/roles`
-   **TypeScript Frontend**: `resources/js/modules/users/{types.ts,api.ts,index.ts}` + `resources/views/modules/users/index.blade.php` (`GET /users`)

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
    'frontend_ts_path' => resource_path('js/modules'),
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
| `php artisan mel:module {name}` | Generate a flat backend module in `modules/{slug}/` and TypeScript + Blade frontend in `resources/`. |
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
