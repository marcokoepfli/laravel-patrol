<p align="center">
    <img src="art/logo.svg" width="550" alt="Laravel Patrol">
</p>

<p align="center">
    <a href="https://packagist.org/packages/marcokoepfli/laravel-patrol"><img src="https://img.shields.io/packagist/v/marcokoepfli/laravel-patrol.svg?style=flat-square" alt="Latest Version on Packagist"></a>
    <a href="https://github.com/marcokoepfli/laravel-patrol/actions?query=workflow%3Arun-tests+branch%3Amain"><img src="https://img.shields.io/github/actions/workflow/status/marcokoepfli/laravel-patrol/run-tests.yml?branch=main&label=tests&style=flat-square" alt="Tests"></a>
    <a href="https://github.com/marcokoepfli/laravel-patrol/actions?query=workflow%3APHPStan+branch%3Amain"><img src="https://img.shields.io/github/actions/workflow/status/marcokoepfli/laravel-patrol/phpstan.yml?branch=main&label=phpstan&style=flat-square" alt="PHPStan"></a>
    <a href="https://packagist.org/packages/marcokoepfli/laravel-patrol"><img src="https://img.shields.io/packagist/dt/marcokoepfli/laravel-patrol.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Patrol is a linter for the things Larastan and Pint don't look at: whether your app uses Laravel the way the docs tell you to. One command, no setup, and every finding comes with a fix and a link to the matching section of the Laravel docs.

```bash
composer require --dev marcokoepfli/laravel-patrol
php artisan patrol
```

<p align="center">
    <img src="art/example-output.svg" width="750" alt="Laravel Patrol example output">
</p>

Requires PHP 8.3+ and Laravel 12 or 13.

## What it checks

The `recommended` preset is on by default. `relaxed` only contains the errors, `strict` adds the opinionated rules.

| Rule | Severity | Preset | What it catches |
|------|----------|--------|-----------------|
| [`no-env-outside-config`](docs/rules/no-env-outside-config.md) | error | relaxed | `env()` outside of config files (PHP and Blade). It returns `null` once the config is cached |
| [`no-debug-statements`](docs/rules/no-debug-statements.md) | error | relaxed | `dd()`, `dump()`, `ray()`, `var_dump()`, `->dd()`, `@dd`, `@dump` |
| [`no-unescaped-request-data`](docs/rules/no-unescaped-request-data.md) | error | relaxed | `{!! request('q') !!}` and friends |
| [`no-raw-sql-interpolation`](docs/rules/no-raw-sql-interpolation.md) | warning | recommended | Variables interpolated or concatenated into `DB::raw()`, `whereRaw()`, `selectRaw()`, ... |
| [`no-unvalidated-mass-assignment`](docs/rules/no-unvalidated-mass-assignment.md) | warning | recommended | `Model::create($request->all())`, `->update($request->all())`, `->fill(...)` |
| [`no-queries-in-blade`](docs/rules/no-queries-in-blade.md) | warning | recommended | `User::all()` or `DB::table()` inside a view |
| [`no-string-route-actions`](docs/rules/no-string-route-actions.md) | warning | recommended | `'UserController@index'` instead of `[UserController::class, 'index']` |
| [`no-superglobals`](docs/rules/no-superglobals.md) | warning | recommended | `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_FILES`, `$_SESSION` |
| [`no-exit`](docs/rules/no-exit.md) | warning | recommended | `exit` and `die` outside of console commands |
| [`use-form-requests`](docs/rules/use-form-requests.md) | warning | recommended | Inline validation with more than 4 rules in a controller |
| [`use-resource-controllers`](docs/rules/use-resource-controllers.md) | warning | strict | 4 or more CRUD routes for one controller registered by hand |
| [`no-fat-controllers`](docs/rules/no-fat-controllers.md) | warning | strict | Controller methods with more than 10 statements |
| [`no-unguarded-models`](docs/rules/no-unguarded-models.md) | warning | strict | `$guarded = []` and `Model::unguard()` |
| [`prevent-lazy-loading`](docs/rules/prevent-lazy-loading.md) | info | strict | Neither `Model::shouldBeStrict()` nor `preventLazyLoading()` is set up |
| [`use-attribute-accessors`](docs/rules/use-attribute-accessors.md) | info | strict | `getFooAttribute()` / `setFooAttribute()` instead of `Attribute::make()` |
| [`use-blade-components`](docs/rules/use-blade-components.md) | info | strict | `@include` where a component would do |

PHP files are parsed with [nikic/php-parser](https://github.com/nikic/PHP-Parser), so `env()` in a string or a comment is not reported and `$importer->validate()` is not mistaken for request validation. Controllers and models are recognised by their class, not by their folder, which means modules and domain folders work too.

Every rule has a page with an example, the reasoning and its options. Click its name in the table. `php artisan patrol:rules` shows the list for your project, including your own rules.

## Usage

```bash
# info is hidden by default
php artisan patrol --severity=info

# only some rules
php artisan patrol --rule=no-env-outside-config --rule=no-debug-statements

# only some files or folders
php artisan patrol app/Http routes/api.php

# only files with uncommitted changes
php artisan patrol --dirty
```

The exit code is non-zero as soon as there is a warning or an error. Use `--fail-on=error` to only fail on errors, or `--fail-on=info` to be strict.

### Adding Patrol to an existing project

Nobody wants to fix 200 findings before the first green build. Write the current state to a baseline and only new violations are reported from then on:

```bash
php artisan patrol --generate-baseline
```

Commit `patrol-baseline.json`. The baseline does not store line numbers, so it keeps working when code moves around. `--no-baseline` shows everything again.

### CI

```yaml
- name: Patrol
  run: php artisan patrol --format=github
```

`--format=github` turns violations into annotations on the pull request. There is also `--format=json`.

### Ignoring a violation

Put `@patrol-ignore` on the same line or the line above. Add rule IDs to only silence those:

```php
// @patrol-ignore
$key = env('APP_KEY');

$sorted = $query->orderByRaw("$column desc"); // @patrol-ignore no-raw-sql-interpolation
```

```blade
{{-- @patrol-ignore use-blade-components --}}
@include('partials.legacy')
```

### AI agents

If you use [Laravel Boost](https://laravel.com/docs/boost), Patrol ships a guideline that tells your agent to run `php artisan patrol --dirty --format=json` after it changed code and to fix what it finds. It is picked up by `php artisan boost:install`.

## Configuration

```bash
php artisan vendor:publish --tag="patrol-config"
```

```php
// config/patrol.php
use MarcoKoepfli\LaravelPatrol\Rules;

return [
    'version' => null,              // 12 or 13, null detects the installed version
    'preset' => 'recommended',      // relaxed, recommended, strict

    'rules' => [
        Rules\NoExit::class => false,                                 // turn a rule off
        Rules\NoUnguardedModels::class => true,                       // turn a rule on
        Rules\UseFormRequests::class => ['max_inline_rules' => 6],    // pass options
        Rules\UseBladeComponents::class => ['severity' => 'warning'], // every rule accepts a severity
    ],

    'paths' => ['app', 'routes', 'config', 'resources'],
    'exclude' => ['vendor', 'node_modules', 'storage'],
    'baseline' => 'patrol-baseline.json',
    'custom_rules' => [],
];
```

Rule options:

| Rule | Option | Default |
|------|--------|---------|
| `NoEnvOutsideConfig` | `config_paths` | `['config']` |
| `UseFormRequests` | `max_inline_rules` | `4` |
| `UseResourceControllers` | `min_actions` | `4` |
| `NoFatControllers` | `max_statements` | `10` |

## Writing your own rules

```bash
php artisan make:patrol-rule NoFacadesInModels
```

This creates `app/Patrol/NoFacadesInModels.php`. A rule gets every file once and returns what it found:

```php
class NoFacadesInModels extends AbstractRule
{
    public function id(): string
    {
        return 'no-facades-in-models';
    }

    public function description(): string
    {
        return 'Models should not reach for the Cache facade.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('eloquent');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        if (! $file->isIn('app/Models')) {
            return [];
        }

        $violations = [];

        foreach ($this->analyzer()->findStaticCalls($ast, 'Cache') as $call) {
            $violations[] = $this->violation('Cache facade used in a model', $file, $call, 'Move caching into a repository or action.');
        }

        return $violations;
    }
}
```

Implement `checkBlade(SourceFile $file)` for views, and `finish(ProjectContext $context)` if the rule needs to look at the project as a whole. Rules are resolved from the container, so constructor injection works. Register the class in `custom_rules` and it runs with everything else, including `@patrol-ignore`, the baseline and options from the config.

## Upgrading from 1.x

See [UPGRADING.md](UPGRADING.md).

## Testing

```bash
composer test
composer analyse
composer format
```

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details. Ideas for new rules are very welcome. A rule has the best chance when it points at something that breaks in production or that the Laravel docs explicitly recommend.

## Credits

- [Marco Koepfli](https://github.com/marcokoepfli)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
