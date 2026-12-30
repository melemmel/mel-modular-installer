---
name: laravel-modular-monolith
description: Architect, scaffold, extend, and maintain Laravel 12/13 modular monolith applications powered by mel/modular-installer. Use whenever creating modules, API endpoints, services, form requests, resources, policies, authentication, RBAC rules, or seeders in a project with a modules/ directory.
---

# Laravel Modular Monolith Architecture (`mel/modular-installer`)

Follow these strict conventions when building or modifying modules in this Laravel project.

## Directory Layout

- Top-level container folder is lowercase `modules/`.
- Each module folder inside `modules/` is **StudlyCase** (e.g. `modules/Auth`, `modules/Users`, `modules/Rbac`, `modules/Orders`).
- Never create nested `app/`, `Http/`, or frontend `resources/` folders inside `modules/{Name}/`.
- Every module follows this flat StudlyCase structure:

```text
modules/
└── {Name}/
    ├── Controllers/
    │   ├── Api/           # Backend JSON API controllers (always use Services, Requests, Resources)
    │   └── Web/           # Frontend Blade page controllers (render views from resources/views/)
    ├── Database/
    │   ├── Factories/
    │   ├── Migrations/
    │   └── Seeders/       # Idempotent {Name}ModuleSeeder (never truncate or hardcode IDs)
    ├── Middleware/
    ├── Models/
    ├── Policies/
    ├── Providers/
    │   └── {Name}ServiceProvider.php  # Extends Mel\ModularInstaller\Support\ModuleServiceProvider
    ├── Requests/          # FormRequest validation classes
    ├── Resources/         # Eloquent JsonResource serializers
    ├── Routes/
    │   ├── api.php        # Loaded under config('modular.api_prefix', 'api/v1') + api middleware
    │   └── web.php        # Loaded under web middleware
    ├── Services/          # Business logic and DB transactions
    └── module.json
```

## Frontend / Backend Separation

- **Backend** lives exclusively in `modules/{Name}/`.
- **Frontend** lives exclusively in Laravel's default `resources/` directory:
  - Blade pages: `resources/views/modules/{slug}/index.blade.php`
  - Reusable Mel Bootstrap Admin Dashboard components: `resources/views/components/mel/`
  - TypeScript API clients & types: `resources/js/modules/{slug}/{types.ts,api.ts,index.ts}`
  - Shared typed HTTP client: `resources/js/modules/shared/http.ts`
  - Mel Bootstrap Admin theme CSS/TS: `resources/css/mel-admin.css`, `resources/js/mel-admin.ts`

## Coding Rules

1. **Thin Controllers, Fat Services**: Controllers only validate via `FormRequest`, delegate to a `Services/*Service` class, and return a `Resources/*Resource`.
2. **Route Cache Safety**: Never use route closures in `Routes/api.php` or `Routes/web.php`; always bind `[Controller::class, 'method']` so `php artisan mel:deploy` (`optimize` / `route:cache`) succeeds.
3. **Authorization & RBAC**:
   - Use `role:admin,super-admin` and `permission:users.delete` route middleware aliases provided by `modules/Rbac`.
   - Register model policies in `bootModule()` via `Gate::policy(...)`.
4. **Non-Conflicting Seeders**:
   - Name seeders `{Name}ModuleSeeder` under `Modules\{Name}\Database\Seeders`.
   - Always check `Schema::hasTable(...)`, use `firstOrCreate` / `syncWithoutDetaching`, never truncate tables, and run via `php artisan mel:module:seed`.
5. **CLI Workflow**:
   - Generate module: `php artisan mel:module Orders`
   - Install built-in Auth, RBAC, Users samples: `php artisan mel:sample --all`
   - Install Mel Bootstrap Admin Dashboard: `php artisan mel:admin`
   - Seed modules safely: `php artisan mel:module:seed`
   - Prepare deployment: `php artisan mel:deploy --migrate`
