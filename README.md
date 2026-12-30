# Mel Modular Installer

A Laravel package for building **modular monolith** applications with
Artisan commands, a ready-made **Mel Bootstrap Admin Dashboard** (with
unified Light & Dark theming across all Bootstrap components), a
**TypeScript frontend**, built-in **Auth + Users + RBAC** starter
modules, and pre-configured **AI Agent Skills** (Laravel Modular
Monolith + Bootstrap).

## Features

-   **Clean StudlyCase backend modules** directly under lowercase
    `modules/{Name}/` (`modules/Auth`, `modules/Users`, `modules/Rbac`)
    with `Controllers/Api`, `Controllers/Web`, `Database/Migrations`,
    `Database/Seeders`, `Database/Factories`, `Middleware`, `Models`,
    `Policies`, `Providers`, `Requests`, `Resources`, `Routes`, and
    `Services` (no nested `app/`, `Http/`, or frontend `resources/`
    folders inside backend modules).
-   **Ready-made White-Labeled Bootstrap 5.3 Admin Dashboard** in
    Laravel's default `resources/` directory (`resources/css/admin.css`,
    `resources/js/admin.ts`, `resources/views/admin/`, and 23 reusable
    `<x-admin.*>` Blade components): collapsible `#1c2333` sidebar
    (`260px` / `72px` icon rail), flat `64px` topbar with `⌘K` search,
    6 accent color presets (Blue, Purple, Teal, Rose, Amber, Graphite),
    Light/Dark modes, and layout density toggle—branded dynamically from
    `config('app.name')`.
-   **TypeScript frontend API layer** under `resources/js/modules/`
    (`shared/http.ts`, `{slug}/types.ts`, `{slug}/api.ts`,
    `{slug}/index.ts`).
-   **Built-in starter modules**:
    -   `modules/Auth` — Registration, Login, Logout, Current User API +
        Mel Bootstrap Login, Register, Dashboard, and Component Gallery
        pages.
    -   `modules/Users` — Users CRUD API, `UserService`, Form Requests,
        `UserResource`, `UserPolicy`, and interactive Users Management UI.
    -   `modules/Rbac` — Roles & Permissions API, `RoleService`,
        `PermissionService`, `HasRoles` trait, `role` & `permission`
        middleware aliases, Laravel `Gate::before` integration, and
        interactive RBAC UI.
-   **Pre-configured AI Agent Skills**: `mel:install` and `mel:skills`
    publish `.agents/skills/` including `laravel-modular-monolith`,
    `mel-bootstrap-admin`, and the official `twbs/bootstrap` skills.
-   **Non-conflicting, idempotent seeders** (`php artisan
    mel:module:seed`) that never collide with Laravel's `DatabaseSeeder`.

## Requirements

-   PHP 8.3 or later
-   Composer 2
-   Laravel 12 or 13

## Installation

Install the package via Composer:

```bash
composer require mel/modular-installer
```

### Full starter setup (recommended)

Initialize `modules/`, publish `config/modular.php`, install AI Agent
Skills into `.agents/skills/`, install the **Mel Bootstrap Admin
Dashboard**, and install the **Auth**, **Rbac**, and **Users** modules:

```bash
php artisan mel:install --with-samples
php artisan migrate
php artisan mel:module:seed
```

Start your app (`php artisan serve`) and visit:

-   `/dashboard` — **Mel Bootstrap Admin Dashboard**
-   `/admin/components` — **Complete Themed Bootstrap Components Gallery**
-   `/login` & `/register` — **Authentication**
-   `/users` — **Users Management**
-   `/rbac` — **Roles & Permissions**

Default seeded admin account (override via `MEL_ADMIN_EMAIL` / `MEL_ADMIN_PASSWORD`):

-   Email: `superadmin@example.com`
-   Password: `password123`

## Quick start

Generate a new module (StudlyCase folder under `modules/`):

```bash
php artisan mel:module Orders
php artisan mel:module UserProfiles
```

Install individual pieces anytime:

```bash
php artisan mel:sample           # installs Auth, Rbac, Users + Mel Bootstrap Admin
php artisan mel:sample auth      # installs modules/Auth only
php artisan mel:sample rbac      # installs modules/Rbac only
php artisan mel:sample users     # installs modules/Users only
php artisan mel:admin            # installs Mel Bootstrap Admin Dashboard & components
php artisan mel:skills           # installs .agents/skills/ for AI coding agents
php artisan mel:module:seed      # runs non-conflicting idempotent module seeders
```

## Generated structure

Running `php artisan mel:module UserProfiles` generates:

```text
modules/
└── UserProfiles/
    ├── Controllers/
    │   ├── Api/
    │   │   └── UserProfileController.php
    │   └── Web/
    │       └── UserProfilePageController.php
    ├── Database/
    │   ├── Factories/
    │   ├── Migrations/
    │   └── Seeders/
    │       └── UserProfilesModuleSeeder.php
    ├── Middleware/
    ├── Models/
    ├── Policies/
    ├── Providers/
    │   └── UserProfilesServiceProvider.php
    ├── Requests/
    │   └── StoreUserProfileRequest.php
    ├── Resources/
    │   └── UserProfileResource.php
    ├── Routes/
    │   ├── api.php
    │   └── web.php
    ├── Services/
    │   └── UserProfileService.php
    └── module.json

resources/                                  # Default Laravel frontend folder
├── css/
│   └── admin.css                           # Bootstrap 5.3 admin theme (6 accents + dark mode)
├── js/
│   ├── admin.ts                            # Theme, accent presets, density, sidebar, ⌘K search
│   └── modules/
│       ├── shared/http.ts                  # Typed HTTP client & pagination types
│       └── user-profiles/{types.ts,api.ts,index.ts}
└── views/
    ├── components/admin/                   # 23 reusable white-labeled <x-admin.*> Blade components
    ├── admin/{dashboard,components}.blade.php
    └── modules/user-profiles/index.blade.php

.agents/skills/                             # Pre-configured AI Agent Skills
├── laravel-modular-monolith/SKILL.md
├── mel-bootstrap-admin/SKILL.md
└── bootstrap-*/SKILL.md                    # Official twbs/bootstrap skills
```

## Bootstrap 5.3 Admin Dashboard Components

All Bootstrap 5.3 components are themed cohesively across **6 accent
color presets** (`blue`, `purple`, `teal`, `rose`, `amber`, `graphite`)
and **Light / Dark modes** (`data-bs-theme="light"|"dark"`), white-labeled
with `config('app.name')`, and published as reusable Blade components in
`resources/views/components/admin/`:

-   **Layouts**: `<x-admin.layout>`, `<x-admin.auth-layout>`
-   **Cards & Metrics**: `<x-admin.card>`, `<x-admin.stat-card>`
-   **Navigation**: `<x-admin.breadcrumb>`, `<x-admin.tabs>`,
    `<x-admin.pagination>`, `<x-admin.dropdown>`
-   **Feedback & Overlays**: `<x-admin.alert>`, `<x-admin.badge>`,
    `<x-admin.toast>`, `<x-admin.progress>`, `<x-admin.spinner>`,
    `<x-admin.modal>`, `<x-admin.offcanvas>`
-   **Data & Surfaces**: `<x-admin.table>`, `<x-admin.accordion>`,
    `<x-admin.list-group>`
-   **Forms & Buttons**: `<x-admin.button>`, `<x-admin.input>`,
    `<x-admin.select>`, `<x-admin.textarea>`, `<x-admin.switch>`

## Artisan commands

| Command | Description |
| --- | --- |
| `php artisan mel:install` | Initialize `modules/`, publish `config/modular.php`, and install `.agents/skills/`. |
| `php artisan mel:install --with-samples` | Full setup including `Auth`, `Rbac`, `Users`, Mel Bootstrap Admin Dashboard, and AI skills. |
| `php artisan mel:module {name}` | Generate a StudlyCase backend module in `modules/{Name}/` + TypeScript & Blade frontend. |
| `php artisan mel:sample [preset]` | Install built-in sample modules (`auth`, `rbac`, `users`, or `--all`). |
| `php artisan mel:admin` | Install/refresh the Mel Bootstrap Admin Dashboard theme and components. |
| `php artisan mel:skills` | Install/refresh AI Agent Skills in `.agents/skills/`. |
| `php artisan mel:module:list` | List discovered modules, folders, status, and providers. |
| `php artisan mel:module:enable {name}` | Enable a module. |
| `php artisan mel:module:disable {name}` | Disable a module. |
| `php artisan mel:module:seed [name]` | Run non-conflicting, idempotent module seeders. |
| `php artisan mel:deploy [--migrate] [--force]` | Prepare deployment with production safeguards. |

## Testing

```bash
composer test
```

## License

Mel Modular Installer is open-sourced software licensed under the [MIT license](LICENSE).

## Links

-   GitHub: `https://github.com/melemmel/mel-modular-installer`
-   Packagist: `https://packagist.org/packages/mel/modular-installer`
