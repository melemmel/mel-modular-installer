<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Backend Modules Directory
    |--------------------------------------------------------------------------
    |
    | Base directory where backend modules live. Each module folder uses
    | StudlyCase (e.g. modules/Auth, modules/Users, modules/Rbac) with a
    | StudlyCase Database/ folder matching PSR-4 namespaces directly.
    |
    */
    'modules_path' => base_path('modules'),

    /*
    |--------------------------------------------------------------------------
    | Frontend Paths (Default Laravel resources/ Directory — TypeScript + Bootstrap)
    |--------------------------------------------------------------------------
    |
    | Ready-made Mel Bootstrap Admin Dashboard Blade views, reusable Blade
    | components, CSS theme, and TypeScript API clients live inside Laravel's
    | default resources/ directory.
    |
    */
    'frontend_views_path' => resource_path('views/modules'),
    'frontend_ts_path' => resource_path('js/modules'),
    'admin_views_path' => resource_path('views/mel-admin'),
    'admin_components_path' => resource_path('views/components/mel'),
    'frontend_css_path' => resource_path('css'),
    'frontend_js_root_path' => resource_path('js'),

    /*
    |--------------------------------------------------------------------------
    | AI Agent Skills Directory
    |--------------------------------------------------------------------------
    |
    | Directory where Mel Modular Monolith & Bootstrap agent skills are
    | published for AI coding assistants.
    |
    */
    'skills_path' => base_path('.agents/skills'),

    /*
    |--------------------------------------------------------------------------
    | Base Namespace
    |--------------------------------------------------------------------------
    */
    'namespace' => 'Modules',

    /*
    |--------------------------------------------------------------------------
    | Automatic Discovery
    |--------------------------------------------------------------------------
    */
    'auto_discover' => true,

    /*
    |--------------------------------------------------------------------------
    | Separated Backend API & Frontend Web Routing
    |--------------------------------------------------------------------------
    */
    'api_prefix' => 'api/v1',
    'api_middleware' => ['api'],
    'web_middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Explicit Module Overrides
    |--------------------------------------------------------------------------
    */
    'modules' => [],
];
