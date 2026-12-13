<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Laravel Version
    |--------------------------------------------------------------------------
    |
    | Rules are filtered by this version and documentation links point to
    | the matching docs. Leave it at null to detect the installed version.
    |
    */

    'version' => null,

    /*
    |--------------------------------------------------------------------------
    | Preset
    |--------------------------------------------------------------------------
    |
    | "relaxed" only reports things that break or are dangerous in production,
    | "recommended" adds the conventions most teams agree on, "strict" adds
    | the opinionated ones. Run "php artisan patrol:rules" to see them all.
    |
    */

    'preset' => 'recommended',

    /*
    |--------------------------------------------------------------------------
    | Rules
    |--------------------------------------------------------------------------
    |
    | Turn single rules on or off, or pass options to them. Every rule
    | accepts a "severity" option (error, warning, info).
    |
    | \MarcoKoepfli\LaravelPatrol\Rules\NoExit::class => false,
    | \MarcoKoepfli\LaravelPatrol\Rules\UseBladeComponents::class => true,
    | \MarcoKoepfli\LaravelPatrol\Rules\UseFormRequests::class => ['max_inline_rules' => 6],
    |
    */

    'rules' => [],

    /*
    |--------------------------------------------------------------------------
    | Paths
    |--------------------------------------------------------------------------
    |
    | Directories to scan, relative to the base path. Add your module or
    | domain directories here if your code lives outside of "app".
    |
    */

    'paths' => [
        'app',
        'routes',
        'config',
        'resources',
    ],

    'exclude' => [
        'vendor',
        'node_modules',
        'storage',
    ],

    /*
    |--------------------------------------------------------------------------
    | Baseline
    |--------------------------------------------------------------------------
    |
    | Violations listed in this file are not reported. Create it with
    | "php artisan patrol --generate-baseline" and commit it.
    |
    */

    'baseline' => 'patrol-baseline.json',

    /*
    |--------------------------------------------------------------------------
    | Custom Rules
    |--------------------------------------------------------------------------
    |
    | Your own rule classes. Create one with "php artisan make:patrol-rule".
    |
    */

    'custom_rules' => [],

];
