# no-env-outside-config

Severity: `error` · Preset: `relaxed` and up

Reports `env()` calls anywhere outside your config files, including Blade views.

## Reported

```php
class StripeClient
{
    public function __construct()
    {
        $this->key = env('STRIPE_SECRET');
    }
}
```

## Better

```php
// config/services.php
'stripe' => [
    'secret' => env('STRIPE_SECRET'),
],

// StripeClient.php
$this->key = config('services.stripe.secret');
```

## Why

In production you run `php artisan config:cache`. From that moment the `.env` file is no longer loaded and `env()` returns `null` everywhere except in the config files that were cached. The code works on your machine and breaks after the deploy, which is why this one is an error.

Laravel docs: https://laravel.com/docs/configuration#configuration-caching

## Good to know

The `@env('local')` Blade directive is fine and not reported.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoEnvOutsideConfig::class => ['config_paths' => ['config']],
],
```

| Option | Default | |
|--------|---------|---|
| `config_paths` | `['config']` | Folders in which `env()` is allowed. Add yours if config files live somewhere else, for example `['config', 'app/Config']`. |
| `severity` | `error` | `error`, `warning` or `info` |

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-env-outside-config
```
