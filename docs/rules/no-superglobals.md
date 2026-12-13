# no-superglobals

Severity: `warning` · Preset: `recommended` and up

Reports `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_FILES` and `$_SESSION`.

## Reported

```php
$page = $_GET['page'] ?? 1;
$_SESSION['cart'][] = $productId;
```

## Better

```php
$page = $request->integer('page', 1);
session()->push('cart', $productId);
```

## Why

Laravel does not fill the superglobals in tests, queued jobs or under Octane, and it does not use PHP's native session at all. Code that reads them works in the browser and nowhere else.

Laravel docs: https://laravel.com/docs/requests#input

## Good to know

`$_SERVER` and `$_ENV` are not reported.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoSuperglobals::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-superglobals
```
