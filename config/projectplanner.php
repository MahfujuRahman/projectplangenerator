<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable/Disable Project Planner
    |--------------------------------------------------------------------------
    |
    | Enable or disable the entire project planner package.
    |
    */
    'enabled' => env('PROJECT_PLANNER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Route Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the route prefix and middleware for the project planner.
    | Set 'enabled' to false to disable all routes.
    |
    */
    'route' => [
        'enabled' => env('PROJECT_PLANNER_ROUTE_ENABLED', true),
        'prefix' => env('PROJECT_PLANNER_PREFIX', 'project-planner'),
        'middleware' => ['web'], // Add 'auth' if you want authentication
        'name' => 'projectplanner.', // Route name prefix
    ],

    /*
    |--------------------------------------------------------------------------
    | Web Path
    |--------------------------------------------------------------------------
    |
    | The base URL path where the project planner will be accessible.
    | This is used for asset loading and navigation.
    |
    */
    'web_path' => env('PROJECT_PLANNER_WEB_PATH', '/project-planner'),

    /*
    |--------------------------------------------------------------------------
    | Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how data is stored. This package uses localStorage (frontend).
    | No database required!
    |
    */
    'storage' => [
        'type' => 'localstorage', // Only localStorage supported
        'key_prefix' => 'project_planner_', // LocalStorage key prefix
    ],

    /*
    |--------------------------------------------------------------------------
    | Import/Export Settings
    |--------------------------------------------------------------------------
    |
    | Enable or disable import/export functionality.
    |
    */
    'import_export' => [
        'pdf' => [
            'enabled' => env('PROJECT_PLANNER_PDF_ENABLED', true),
            'download' => true,
            'upload' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | UI Settings
    |--------------------------------------------------------------------------
    |
    | Configure the user interface settings.
    |
    */
    'ui' => [
        'app_name' => env('PROJECT_PLANNER_APP_NAME', 'Project Planner'),
        'theme' => 'dark', // dark or light
        'date_format' => 'Y-m-d',
        'display_date_format' => 'M d, Y',
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    |
    | Enable or disable specific features.
    |
    */
    'features' => [
        'create_project' => env('PROJECT_PLANNER_FEATURE_CREATE', true),
        'edit_project' => env('PROJECT_PLANNER_FEATURE_EDIT', true),
        'delete_project' => env('PROJECT_PLANNER_FEATURE_DELETE', true),
        'export_pdf' => env('PROJECT_PLANNER_FEATURE_EXPORT_PDF', true),
        'export_excel' => env('PROJECT_PLANNER_FEATURE_EXPORT_EXCEL', true),
        'import_data' => env('PROJECT_PLANNER_FEATURE_IMPORT', true),
        'statistics' => env('PROJECT_PLANNER_FEATURE_STATS', true),
        'charts' => env('PROJECT_PLANNER_FEATURE_CHARTS', true),
    ],
];
