# use-resource-controllers

Severity: `warning` · Preset: `strict`

Reports a controller that has 4 or more of the resource actions (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) registered as separate routes in one file.

## Reported

```php
Route::get('/posts', [PostController::class, 'index']);
Route::post('/posts', [PostController::class, 'store']);
Route::get('/posts/{post}', [PostController::class, 'show']);
Route::put('/posts/{post}', [PostController::class, 'update']);
Route::delete('/posts/{post}', [PostController::class, 'destroy']);
```

## Better

```php
Route::apiResource('posts', PostController::class);

// not all of them?
Route::resource('posts', PostController::class)->only(['index', 'show']);
```

## Why

One line instead of seven, consistent URLs and route names, and nobody has to check whether `update` was registered as PUT or PATCH.

Laravel docs: https://laravel.com/docs/controllers#resource-controllers

## Good to know

Routes with other method names (`export`, `publish`, ...) are not counted.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\UseResourceControllers::class => ['min_actions' => 4],
],
```

| Option | Default | |
|--------|---------|---|
| `min_actions` | `4` | From how many resource actions a controller is reported. |
| `severity` | `warning` | `error`, `warning` or `info` |

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore use-resource-controllers
```
