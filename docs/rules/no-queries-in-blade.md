# no-queries-in-blade

Severity: `warning` · Preset: `recommended` and up

Reports database queries inside Blade views: `DB::...` calls and static calls on classes in a `Models` namespace.

## Reported

```blade
@foreach (\App\Models\Category::all() as $category)
    <option value="{{ $category->id }}">{{ $category->name }}</option>
@endforeach
```

## Better

```php
// controller
return view('products.create', [
    'categories' => Category::orderBy('name')->get(),
]);
```

## Why

A query in a view is invisible when you read the controller, hard to test, and runs again every time the partial is included. Pass the data in, or use a view composer or a component class if many views need it.

Laravel docs: https://laravel.com/docs/views#passing-data-to-views

## Good to know

`@can('create', App\Models\Post::class)` is not a query and not reported.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoQueriesInBlade::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```blade
{{-- @patrol-ignore no-queries-in-blade --}}
```
