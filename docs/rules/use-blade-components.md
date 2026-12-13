# use-blade-components

Severity: `info` · Preset: `strict`

Reports `@include`. The conditional variants (`@includeIf`, `@includeWhen`, `@includeUnless`, `@includeFirst`) are left alone.

## Reported

```blade
@include('partials.alert', ['type' => 'error', 'message' => $message])
```

## Better

```blade
<x-alert type="error" :message="$message" />
```

## Why

A component declares what it needs with `@props`, supports slots and does not inherit every variable of the parent view by accident. This is a matter of taste more than correctness, so it is an info in `strict`.

Laravel docs: https://laravel.com/docs/blade#components

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\UseBladeComponents::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```blade
{{-- @patrol-ignore use-blade-components --}}
```
