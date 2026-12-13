# no-exit

Severity: `warning` · Preset: `recommended` and up

Reports `exit` and `die`.

## Reported

```php
if (! $user->isAdmin()) {
    die('Not allowed');
}
```

## Better

```php
abort_unless($user->isAdmin(), 403);
```

## Why

`exit` ends the PHP process on the spot. Middleware does not finish, terminating callbacks do not run, the session may not be saved, and under Octane you just killed a worker that was supposed to serve the next request.

Laravel docs: https://laravel.com/docs/lifecycle

## Good to know

Classes that extend `Command` are skipped. `exit(1)` in a console command is not pretty either, but it does no harm.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoExit::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-exit
```
