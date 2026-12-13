# prevent-lazy-loading

Severity: `info` · Preset: `strict`

Reports once per project when there are models but neither `Model::shouldBeStrict()` nor `Model::preventLazyLoading()` is called anywhere.

## Reported

```php
// AppServiceProvider
public function boot(): void
{
    //
}
```

## Better

```php
public function boot(): void
{
    Model::shouldBeStrict(! $this->app->isProduction());
}
```

## Why

With this switch Laravel throws an exception when a relation is lazy loaded, so an N+1 query shows up while you develop instead of in the slow query log. Keeping it off in production means a missed spot does not take the site down.

Laravel docs: https://laravel.com/docs/eloquent-relationships#preventing-lazy-loading

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\PreventLazyLoading::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).
