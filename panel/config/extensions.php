<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | First-party Extensions
    |--------------------------------------------------------------------------
    |
    | Extensions live under the "extensions/" directory at the panel root, each
    | in its own folder with an extension.json manifest. They register through
    | versioned runtime APIs - never by modifying core files - so they survive
    | panel updates and a broken extension is skipped instead of taking the panel
    | down.
    |
    */
    'enabled' => (bool) env('AEGISONE_EXTENSIONS_ENABLED', true),

    'panel_version' => config('app.version') === 'canary' ? '2.0.0-dev' : config('app.version'),
    'sdk_version' => '2.0.0',
    'progress_retention_seconds' => 3600,

    // How long the result of a head tag callback (registerHeadTags) is cached; 0 disables it.
    'head_tags_cache_seconds' => 60,

    // Requests per minute each client may make to an extension's root path routes.
    'root_routes_per_minute' => 120,

    // Where extension packages are installed.
    'directory' => env('AEGISONE_EXTENSIONS_DIRECTORY', base_path('extensions')),

    // First-party theme packages shipped with the panel. They are discovered alongside
    // installed extensions and are enabled without a database install record. Separate
    // multiple package directories with commas when more than one is bundled.
    'bundled' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('AEGISONE_BUNDLED_THEMES', base_path('packages/themes/arix'))),
    ))),

    // Where enabled extensions' built frontend assets are published.
    'assets_directory' => public_path('assets/extensions'),

    'signed_urls' => [
        'enabled' => (bool) env('AEGISONE_EXTENSIONS_URL_INSTALLS_ENABLED', true),
        'public_key' => 'eMHrvRiVVicU1SwUF8yeV3KXkQq6qAOZpmpilO0dg/o=',
        'issuer' => 'Infraly, LLC',
        'audience' => 'aegisone-panel',
    ],

    // The filesystem disk that holds files uploaded through `file` settings. They are
    // served by the panel from /extension-files with sandboxing headers, so the disk must
    // be private: a public disk (such as `public`) is refused.
    'files_disk' => env('AEGISONE_EXTENSIONS_FILES_DISK', 'local'),
];
