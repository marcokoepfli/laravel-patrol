<?php

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Patrol;

it('resolves the version from a framework version string', function (string $framework, LaravelVersion $expected) {
    expect(LaravelVersion::fromFramework($framework))->toBe($expected);
})->with([
    ['11.44.2', LaravelVersion::V11],
    ['12.0.0', LaravelVersion::V12],
    ['13.46.0', LaravelVersion::V13],
    ['13.x-dev', LaravelVersion::V13],
    ['10.48.0', LaravelVersion::V11],
    ['14.0.0', LaravelVersion::latest()],
]);

it('builds docs urls for the version', function () {
    expect(LaravelVersion::V13->docsUrl('validation'))->toBe('https://laravel.com/docs/13.x/validation');
});

it('detects the installed laravel version by default', function () {
    config()->set('patrol.version', null);

    expect(app(Patrol::class)->version())->toBe(LaravelVersion::fromFramework(app()->version()));
});

it('prefers the configured version', function () {
    config()->set('patrol.version', 11);

    expect(app(Patrol::class)->version())->toBe(LaravelVersion::V11);
});
