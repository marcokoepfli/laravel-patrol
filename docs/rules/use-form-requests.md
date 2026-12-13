# use-form-requests

Severity: `warning` · Preset: `recommended` and up

Reports inline validation in a controller once it has more than 4 rules. Covers `$request->validate()`, `request()->validate()`, `$this->validate()`, `validateWithBag()` and `Validator::make()`.

## Reported

```php
public function store(Request $request)
{
    $data = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users',
        'password' => 'required|min:12|confirmed',
        'company' => 'nullable|string',
        'terms' => 'accepted',
    ]);
}
```

## Better

```php
public function store(StoreUserRequest $request)
{
    $data = $request->validated();
}
```

## Why

Inline validation is fine and the docs show it first. It stops being fine when the rules take up more room than the action itself. A Form Request moves them out, can be reused for the update action and gives authorization a place too.

Laravel docs: https://laravel.com/docs/validation#form-request-validation

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\UseFormRequests::class => ['max_inline_rules' => 4],
],
```

| Option | Default | |
|--------|---------|---|
| `max_inline_rules` | `4` | How many rules are allowed inline. Set it to `0` to report every inline validation. |
| `severity` | `warning` | `error`, `warning` or `info` |

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore use-form-requests
```
