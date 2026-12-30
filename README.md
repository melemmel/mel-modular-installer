# Mel Modular Installer

A Laravel package for building **modular monolith** applications with
Artisan commands, a clean **Modernize Pro Bootstrap 5 (Pistachio Theme)**
starter UI (**Plus Jakarta Sans**, `#5E9C4B` / `#93C572` pistachio
palette, white `270px` sidebar, Tabler icons), a **TypeScript frontend**,
and built-in **Auth + Users + RBAC** starter modules.

## Features

-   **Clean StudlyCase backend modules** directly under lowercase
    `modules/{Name}/` (`modules/Auth`, `modules/Users`, `modules/Rbac`)
    with `Controllers/Api`, `Controllers/Web`, `Database/Migrations`,
    `Database/Seeders`, `Database/Factories`, `Middleware`, `Models`,
    `Policies`, `Providers`, `Requests`, `Resources`, `Routes`, and
    `Services` (no nested `app/`, `Http/`, or frontend `resources/`
    folders inside backend modules).
-   **Modernize Pro Bootstrap 5 Starter UI (Pistachio Theme)** in Laravel's
    default `resources/` directory (`resources/css/admin.css`,
    `resources/js/admin.ts`, `resources/views/admin/`, and reusable
    `<x-admin.*>` Blade components): **Plus Jakarta Sans** typography,
    pure white canvas with soft elevation cards, `#5E9C4B` primary /
    `#93C572` pistachio secondary / `#13DEB9` success / `#FA896B` danger
    palette, `270px` sidebar with collapsible submenus & bottom sticky
    profile card, Pro topbar with Quick Search Modal, Apps Mega Menu,
    Notifications & User Profile dropdowns, white-labeled via
    `config('app.name')`.
-   **Auth-Protected Dashboard & Modernize Pro Pages**: `/dashboard`,
    `/admin/analytics`, `/admin/frontend/*`, `/admin/apps/*`,
    `/admin/pages/*`, `/users`, `/rbac`, `/admin/ui/*`,
    `/admin/sample-page`, and `/admin/components` require authentication
    (`auth` middleware -> redirects guests to `/login`), while `/login`
    and `/register` use `guest` middleware.
-   **TypeScript frontend API layer** under `resources/js/modules/`
    (`shared/http.ts`, `{slug}/types.ts`, `{slug}/api.ts`,
    `{slug}/index.ts`).
-   **Built-in starter modules**:
    -   `modules/Auth` — Registration, Login, Logout, Current User API +
        simple Breeze-style Login, Register, Dashboard, and Components pages.
    -   `modules/Users` — Users CRUD API, `UserService`, Form Requests,
        `UserResource`, `UserPolicy`, and Users List page.
    -   `modules/Rbac` — Roles & Permissions API, `RoleService`,
        `PermissionService`, `HasRoles` trait, `role` & `permission`
        middleware aliases, Laravel `Gate::before` integration, and RBAC page.
-   **Non-conflicting, idempotent seeders** (`php artisan
    mel:module:seed`) that never collide with Laravel's `DatabaseSeeder`.

## Requirements

-   PHP 8.3 or later
-   Composer 2
-   Laravel 12 or 13

## Installation

```bash
composer require mel/modular-installer
php artisan mel:install --with-samples
php artisan migrate
php artisan mel:module:seed
```

Start your app (`php artisan serve`) and visit:

-   `/dashboard` — Modernize Pro NFT Dashboard (`index3.html` layout: live Users/Roles/Permissions metrics, Top Collectibles cards, My Wallets galaxy card, Top NFT table, Featured Creator card, Recent Transactions, Trending Creator, and Recent History table)
-   `/admin/analytics` — Modernize Analytics Dashboard (Sales Overview / Yearly Breakup / Monthly Earnings ApexCharts, Recent Transactions timeline, Top Performers table, and Product cards)
-   `/admin/frontend/*` — Frontend Pages (`homepage`, `about`, `contact`, `blog`, `blog-details`) under the expandable **Frontend page** sidebar menu
-   `/admin/apps/*` — Pro Apps (`profile`, `invoice`, `notes`)
-   `/admin/pages/*` — Pro Pages (`pricing`, `faq`, `account-settings`)
-   `/users` — Users management (solid actions & delete confirmation modal)
-   `/rbac` — Roles & Permissions management (solid actions & delete confirmation modal)
-   `/admin/ui/buttons` — Buttons & outline buttons
-   `/admin/ui/alerts` — Bootstrap alerts
-   `/admin/ui/cards` — Card layouts
-   `/admin/ui/forms` — Standard & disabled forms
-   `/admin/ui/typography` — Headings & inline text elements
-   `/admin/ui/icons` — Tabler Icons gallery
-   `/admin/sample-page` — Starter blank sample page
-   `/admin/components` — Full Bootstrap 5.3 component showcase
-   `/login` & `/register` — Modernize authentication pages

Default seeded admin account (override via `MEL_ADMIN_EMAIL` / `MEL_ADMIN_PASSWORD`):

-   Email: `superadmin@example.com`
-   Password: `password123`

## Quick start

```bash
php artisan mel:module Orders
php artisan mel:module UserProfiles
php artisan mel:module:list
php artisan mel:module:seed
php artisan mel:deploy --migrate
```

## Generated structure

```text
modules/
└── UserProfiles/
    ├── Controllers/{Api,Web}/
    ├── Database/{Factories,Migrations,Seeders}/
    ├── Middleware/
    ├── Models/
    ├── Policies/
    ├── Providers/UserProfilesServiceProvider.php
    ├── Requests/StoreUserProfileRequest.php
    ├── Resources/UserProfileResource.php
    ├── Routes/{api.php,web.php}
    ├── Services/UserProfileService.php
    └── module.json

resources/                                  # Default Laravel frontend folder
├── css/admin.css                           # Modernize Bootstrap 5 theme (Plus Jakarta Sans)
├── js/
│   ├── admin.ts                            # Sidebar toggle & toast helper
│   └── modules/
│       ├── shared/http.ts                  # Typed HTTP client & pagination types
│       └── user-profiles/{types.ts,api.ts,index.ts}
└── views/
    ├── components/admin/                   # Reusable <x-admin.*> Blade components
    ├── admin/{dashboard,analytics,components,sample-page,frontend-*,app-*,page-*,ui-*}.blade.php
    └── modules/user-profiles/index.blade.php
```

## Artisan commands

| Command | Description |
| --- | --- |
| `php artisan mel:install` | Initialize `modules/` and publish `config/modular.php`. |
| `php artisan mel:install --with-samples` | Full setup including `Auth`, `Rbac`, `Users`, and starter UI. |
| `php artisan mel:module {name}` | Generate a StudlyCase backend module in `modules/{Name}/` + TypeScript & Blade frontend. |
| `php artisan mel:sample [preset]` | Install built-in sample modules (`auth`, `rbac`, `users`, or `--all`). |
| `php artisan mel:admin` | Install/refresh the starter Bootstrap 5.3 UI and components. |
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
