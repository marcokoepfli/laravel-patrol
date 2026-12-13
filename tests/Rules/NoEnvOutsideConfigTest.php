<?php

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\Rules\NoEnvOutsideConfig;

it('reports env() in app code', function () {
    $results = inspect(NoEnvOutsideConfig::class, [
        'app/Services/Mailer.php' => '<?php
namespace App\Services;

class Mailer {
    public function key() {
        return env("MAIL_KEY");
    }
}',
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->file)->toBe('app/Services/Mailer.php')
        ->and($results[0]->line)->toBe(6)
        ->and($results[0]->severity)->toBe(Severity::Error);
});

it('allows env() in config files', function () {
    expect(inspect(NoEnvOutsideConfig::class, [
        'config/app.php' => '<?php return ["key" => env("APP_KEY")];',
    ]))->toBeEmpty();
});

it('ignores strings, comments, variables and methods named env', function () {
    expect(inspect(NoEnvOutsideConfig::class, [
        'app/Service.php' => '<?php
// env("FOO")
$env = "env(\'FOO\')";
$app->env("FOO");
App::env("FOO");',
    ]))->toBeEmpty();
});

it('reports env() in blade views', function () {
    $results = inspect(NoEnvOutsideConfig::class, [
        'resources/views/home.blade.php' => "<title>{{ env('APP_NAME') }}</title>\n{{-- env('IGNORED') --}}\n{{ \$app->env('x') }}",
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->line)->toBe(1);
});

it('does not confuse the @env directive with env()', function () {
    expect(inspect(NoEnvOutsideConfig::class, [
        'resources/views/home.blade.php' => "@env('local')\n<p>debug</p>\n@endenv",
    ]))->toBeEmpty();
});

it('accepts additional config directories', function () {
    $files = ['app/Config/api.php' => '<?php return ["key" => env("API_KEY")];'];

    expect(inspect(NoEnvOutsideConfig::class, $files))->toHaveCount(1)
        ->and(inspect(NoEnvOutsideConfig::class, $files, ['config_paths' => ['config', 'app/Config']]))->toBeEmpty();
});

it('skips files with syntax errors', function () {
    expect(inspect(NoEnvOutsideConfig::class, [
        'app/Broken.php' => '<?php class { env("FOO") {{{',
    ]))->toBeEmpty();
});

it('links to the docs of the given version', function () {
    expect((new NoEnvOutsideConfig)->docsUrl(LaravelVersion::V12))
        ->toBe('https://laravel.com/docs/12.x/configuration#configuration-caching');
});
