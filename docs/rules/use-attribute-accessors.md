# use-attribute-accessors

Severity: `info` · Preset: `strict`

Reports `getFooAttribute()` and `setFooAttribute()` methods on models.

## Reported

```php
public function getFullNameAttribute(): string
{
    return "{$this->first_name} {$this->last_name}";
}
```

## Better

```php
protected function fullName(): Attribute
{
    return Attribute::make(
        get: fn () => "{$this->first_name} {$this->last_name}",
    );
}
```

## Why

The old syntax still works, but the docs have only described `Attribute::make()` for several major versions. It keeps getter and setter of one attribute together and supports caching.

Laravel docs: https://laravel.com/docs/eloquent-mutators#accessors-and-mutators

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\UseAttributeAccessors::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore use-attribute-accessors
```
