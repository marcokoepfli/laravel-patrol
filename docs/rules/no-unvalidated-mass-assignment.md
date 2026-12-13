# no-unvalidated-mass-assignment

Severity: `warning` · Preset: `recommended` and up

Reports `$request->all()` (or `request()->all()`, `$request->input()`) passed to `create()`, `update()`, `fill()`, `forceFill()`, `insert()`, `firstOrCreate()` or `updateOrCreate()`.

## Reported

```php
public function store(Request $request)
{
    return User::create($request->all());
}
```

## Better

```php
public function store(StoreUserRequest $request)
{
    return User::create($request->validated());
}

// or pick the fields yourself
$user->update($request->safe()->only(['name', 'email']));
```

## Why

`all()` contains whatever the client decided to send, not just the fields of your form. With `$fillable` set up right the damage is limited, but one attribute too many in that list and a user makes themselves an admin. `validated()` only ever contains what you asked for.

Laravel docs: https://laravel.com/docs/validation#working-with-validated-input

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoUnvalidatedMassAssignment::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-unvalidated-mass-assignment
```
