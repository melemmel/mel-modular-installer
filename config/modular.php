<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Backend Modules Directory
    |--------------------------------------------------------------------------
    |
    | Lowercase base directory where backend modules live directly without
    | nested app/, Http/, or frontend resources/ folders.
    |
    */
    'modules_path' => base_path('modules'),

    /*
    |--------------------------------------------------------------------------
    | Frontend Paths (Default Laravel resources/ Directory — TypeScript + Blade)
    |--------------------------------------------------------------------------
    |
    | Frontend Blade views and TypeScript API clients/types are generated
    | inside Laravel's default resources/ directory to keep frontend and
    | backend cleanly separated.
    |
    */
    'frontend_views_path' => resource_path('views/modules'),
    'frontend_ts_path' => resource_path('js/modules'),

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
