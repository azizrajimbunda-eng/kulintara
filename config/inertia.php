<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Page Paths
    |--------------------------------------------------------------------------
    |
    | The package default is `resource_path('js/Pages')` with a capital P,
    | while this application keeps its pages in `resources/js/pages`,
    | lowercase, as the Laravel starter kit generates them. On a
    | case-insensitive filesystem — macOS by default — the mismatch is
    | invisible. On a case-sensitive one, meaning every Linux server and CI
    | runner, `assertInertia` finds no page at all and every such test fails.
    | Keep both `page_paths` entries lowercase.
    |
    | Only the keys this application actually needs to change are listed here.
    | Inertia's ServiceProvider calls mergeConfigFrom, so any top-level key
    | absent from this file falls through to the package default and keeps
    | tracking upstream. Note the merge is shallow: a nested array given here
    | replaces its package counterpart outright, which is why `testing` must
    | list `page_extensions` too rather than relying on inheritance.
    |
    */

    'page_paths' => [

        resource_path('js/pages'),

    ],

    'testing' => [

        'ensure_pages_exist' => true,

        'page_paths' => [

            resource_path('js/pages'),

        ],

        'page_extensions' => [

            'js',
            'jsx',
            'svelte',
            'ts',
            'tsx',
            'vue',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | History Encryption
    |--------------------------------------------------------------------------
    |
    | Inertia keeps each visit's props in the browser's history state so the
    | back button can restore a page without a server round trip. For this
    | application those props are a general ledger, a trial balance, or the
    | full user list — so on a shared agency workstation, pressing Back after
    | logout would re-render them for whoever is sitting there next.
    |
    | Encryption is OFF by default, deliberately. It depends on the Web Crypto
    | API, which browsers expose only in a secure context — HTTPS or
    | localhost. On a plain-HTTP deployment, which is what an agency intranet
    | typically is, @inertiajs/core cannot mint a key and its encrypt path
    | rejects rather than degrading, so enabling this by default risks
    | breaking navigation on exactly the deployments this software targets.
    |
    | Turn it on with INERTIA_ENCRYPT_HISTORY=true once the instance is served
    | over HTTPS. The logout protection does not depend on it:
    | AuthenticatedSessionController calls Inertia::clearHistory() regardless,
    | which discards the stored state whether or not it was encrypted.
    |
    */

    'history' => [

        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', false),

    ],

];
