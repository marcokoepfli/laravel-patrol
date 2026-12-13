# no-debug-statements

Severity: `error` · Preset: `relaxed` and up

Reports leftover debug calls: `dd()`, `dump()`, `ddd()`, `ray()`, `var_dump()`, chained `->dd()` / `->dump()` / `->ray()`, and `@dd` / `@dump` in Blade.

## Reported

```php
$orders = Order::where('paid', true)->get();
dd($orders);

User::query()->where('active', true)->dump()->get();
```

## Better

```php
$orders = Order::where('paid', true)->get();

logger()->debug('Paid orders loaded', ['count' => $orders->count()]);
```

## Why

A forgotten `dd()` stops the request and prints your data to whoever is looking. `dump()` is quieter but still leaks internals into the page. They are great while debugging and should never reach the main branch.

Laravel docs: https://laravel.com/docs/helpers#method-dd

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoDebugStatements::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-debug-statements
```
