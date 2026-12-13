# no-unguarded-models

Severity: `warning` · Preset: `strict`

Reports models with `protected $guarded = [];` and calls to `Model::unguard()`.

## Reported

```php
class User extends Model
{
    protected $guarded = [];
}
```

## Better

```php
class User extends Model
{
    protected $fillable = ['name', 'email', 'password'];
}
```

## Why

An unguarded model accepts every column in `create()` and `update()`. That is safe exactly as long as nobody ever passes unvalidated input to it. Plenty of teams work this way on purpose, so the rule is opt-in through `strict`.

Laravel docs: https://laravel.com/docs/eloquent#mass-assignment

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoUnguardedModels::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-unguarded-models
```
