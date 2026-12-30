# Mel Modular Installer

A Laravel package for building **modular monolith** applications with
Artisan commands. Mel Modular Installer provides a consistent module
structure and a starting point for discovering and managing application
modules.

> **Project status:** Early development / MVP. Review the implementation
> and run the test suite in your target Laravel version before using it
> in production.

## Features

-   Initialize a `Modules/` directory in an existing Laravel
    application.
-   Generate modules from package stubs.
-   Discover modules through their `module.json` manifests.
-   Enable and disable modules.
-   Display registered modules.
-   Load module service providers.
-   Load module routes, migrations, and views through each module\'s
    service provider.
-   Provide a basic deployment-preparation command.

## Requirements

-   PHP 8.3 or later
-   Composer 2
-   Laravel 12 or 13
-   A database supported by your Laravel application (for example, MySQL
    or SQLite)

The package\'s Laravel compatibility is defined by the constraints in
`composer.json`.

## Installation

Install the package through Composer:

``` bash
composer require mel/modular-installer
```

Initialize the modular architecture:

``` bash
php artisan mel:install
```

The installer creates the configured module directory (by default,
`Modules/`) and publishes the package configuration when it is not
already present.

## Quick start

Generate a module:

``` bash
php artisan mel:module Users
```

Generate more modules:

``` bash
php artisan mel:module Reports
php artisan mel:module Settings
```

List modules:

``` bash
php artisan mel:module:list
```

Enable or disable a module:

``` bash
php artisan mel:module:enable Users
php artisan mel:module:disable Users
```

A generated module includes a manifest, service provider, web and API
route files, controller, and directories for models, migrations,
seeders, and views.

## Generated module structure

A generated `Users` module follows this structure:

``` text
Modules/
└── Users/
    ├── Database/
    │   ├── Migrations/
    │   └── Seeders/
    ├── Controllers/
    │   └── ModuleController.php
    ├── Models/
    ├── Providers/
    │   └── ModuleServiceProvider.php
    ├── Resources/
    │   └── Views/
    ├── Routes/
    │   ├── api.php
    │   └── web.php
    └── module.json
```

### Module manifest

Each module has a `module.json` file. A generated manifest looks similar
to:

``` json
{
    "name": "Users",
    "description": "Users module",
    "version": "1.0.0",
    "enabled": true,
    "provider": "Modules\\Users\\Providers\\ModuleServiceProvider",
    "dependencies": []
}
```

-   `name`: module name.
-   `description`: short module description.
-   `version`: module version.
-   `enabled`: whether the module should be loaded.
-   `provider`: fully qualified module service-provider class.
-   `dependencies`: other modules required by this module. Dependency
    enforcement is planned and is not yet implemented in the MVP.

Only load modules whose code you trust. A module service provider
executes PHP code inside your Laravel application.

## Routes

The generated `Routes/web.php` file registers a basic web route under
the module prefix. For the `Users` module, the generated example route
is:

``` php
use Illuminate\Support\Facades\Route;
use Modules\Users\Controllers\ModuleController;

Route::prefix('users')
    ->name('users.')
    ->group(function () {
        Route::get('/', [ModuleController::class, 'index'])
            ->name('index');
    });
```

The generated controller returns a JSON response as a simple smoke test.
You can replace it with a view or application logic.

The generated `Routes/api.php` file is a place for API routes. The
package\'s module service provider loads the route file; configure the
API prefix and middleware to match your application\'s Laravel routing
setup.

## Configuration

Publish the package configuration:

``` bash
php artisan vendor:publish --tag=modular-config
```

This creates `config/modular.php`:

``` php
<?php

return [
    'modules_path' => base_path('Modules'),
    'namespace' => 'Modules',
    'auto_discover' => true,
    'modules' => [],
];
```

  Option            Description
  ----------------- ------------------------------------------------------
  `modules_path`    Directory containing application modules.
  `namespace`       Base namespace intended for modules.
  `auto_discover`   Enables automatic module discovery and loading.
  `modules`         Reserved configuration for explicit module settings.

After changing configuration or module status, clear relevant Laravel
caches where necessary:

``` bash
php artisan optimize:clear
```

## Artisan commands

  Command                                      Description
  -------------------------------------------- ---------------------------------------------------------
  `php artisan mel:install`                    Initialize the modular architecture.
  `php artisan mel:module {name}`              Generate a module.
  `php artisan mel:module:list`                List discovered modules.
  `php artisan mel:module:enable {name}`       Enable a module.
  `php artisan mel:module:disable {name}`      Disable a module.
  `php artisan mel:deploy`                     Run deployment-preparation tasks.
  `php artisan mel:deploy --migrate`           Prepare deployment and run migrations.
  `php artisan mel:deploy --migrate --force`   Run migrations with Laravel\'s production force option.

The deployment command is a convenience for preparing a Laravel
application. It does **not** upload files to a server, create backups,
perform health checks, or provide rollback. Review its behavior before
running it in production.

## Local package development

To develop the package locally, clone or create two sibling directories:

``` text
GitHub/
├── mel-modular-installer/
└── demo-modular-app/
```

In the demo application\'s `composer.json`, add a path repository:

``` json
{
    "repositories": [
        {
            "type": "path",
            "url": "../mel-modular-installer",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

If a `repositories` array already exists, add the path repository to it
rather than replacing the existing entries.

Then install the local package:

``` bash
composer require mel/modular-installer:@dev
```

Verify that Laravel discovers the commands:

``` bash
php artisan list mel
```

Initialize and generate a module:

``` bash
php artisan mel:install
php artisan mel:module Users
php artisan mel:module:list
```

## Testing

Add package tests using PHPUnit or Pest and Laravel\'s package-testing
tooling. At minimum, test:

-   Package service-provider auto-discovery.
-   Configuration publishing and defaults.
-   Module generation and invalid module names.
-   Duplicate module handling.
-   Manifest parsing and malformed manifests.
-   Module enable/disable behavior.
-   Route, migration, and view loading.
-   Deployment command failures and production safeguards.

Do not treat a successful command registration as proof that the package
is production-ready.

## Deployment

A basic preparation command is available:

``` bash
php artisan mel:deploy
```

To include database migrations:

``` bash
php artisan mel:deploy --migrate
```

For production, Laravel may require the force option:

``` bash
php artisan mel:deploy --migrate --force
```

Before using this in a production pipeline, ensure that you have a
verified database backup, reviewed pending migrations, configured
environment variables, and a tested recovery procedure. The current MVP
does not implement automated rollback.

## Roadmap

-   [ ] Module dependency validation and ordering
-   [ ] Module-specific migration and seeder commands
-   [ ] Model, controller, request, and migration generators
-   [ ] Module removal command with confirmation
-   [ ] Module diagnostics and manifest validation
-   [x] Automated package test suite
-   [ ] Deployment failure handling and rollback strategy
-   [ ] Module lifecycle hooks and versioning
-   [ ] Documentation for supported Laravel versions

## Contributing

Contributions, bug reports, and feature requests are welcome.

1.  Fork the repository.
2.  Create a feature branch.
3.  Add or update tests.
4.  Run the test suite.
5.  Submit a pull request describing the change.

Please include your PHP and Laravel versions when reporting an issue.

## License

Mel Modular Installer is open-sourced software licensed under the [MIT
license](LICENSE).

## Links

-   GitHub: `https://github.com/melemmel/mel-modular-installer`
-   Packagist: `https://packagist.org/packages/mel/modular-installer`

The Packagist page will be available after the package is submitted and
indexed.
