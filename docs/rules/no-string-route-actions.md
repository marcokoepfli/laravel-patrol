# no-string-route-actions

Severity: `warning` · Preset: `recommended` and up

Reports routes that reference their controller as a `'Controller@method'` string.

## Reported

```php
Route::get('/users', 'UserController@index');
```

## Better

```php
Route::get('/users', [UserController::class, 'index']);
```

## Why

The string syntax depends on a namespace prefix that new Laravel applications no longer configure, so it tends to work in old projects and fail in new ones. The array syntax is what the docs use: your IDE can jump to it and a renamed controller is caught immediately.

Laravel docs: https://laravel.com/docs/controllers#basic-controllers

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoStringRouteActions::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-string-route-actions
```
