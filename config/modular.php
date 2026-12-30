<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Modules Directory
    |--------------------------------------------------------------------------
    |
    | Lowercase base directory where application modules are stored, following
    | Laravel's top-level directory naming conventions (app, config, database,
    | resources, routes, modules).
    |
    */
    'modules_path' => base_path('modules'),

    /*
    |--------------------------------------------------------------------------
    | Base Namespace
    |--------------------------------------------------------------------------
    |
    | Root PSR-4 namespace used for generated modules (e.g. Modules\Users).
    |
    */
    'namespace' => 'Modules',

    /*
    |--------------------------------------------------------------------------
    | Automatic Discovery
    |--------------------------------------------------------------------------
    |
    | When enabled, module manifests inside modules_path are discovered and
    | enabled module service providers are registered automatically.
    |
    */
    'auto_discover' => true,

    /*
    |--------------------------------------------------------------------------
    | Separated Backend API & Frontend Web Routing
    |--------------------------------------------------------------------------
    |
    | Configure the prefix and middleware groups applied to module API routes
    | (routes/api.php) and frontend web routes (routes/web.php).
    |
    */
    'api_prefix' => 'api/v1',
    'api_middleware' => ['api'],
    'web_middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Explicit Module Overrides
    |--------------------------------------------------------------------------
    |
    | Optionally override individual module settings (for example, enabled
    | state) keyed by module name or slug.
    |
    */
    'modules' => [],
];
