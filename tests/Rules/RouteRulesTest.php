<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoStringRouteActions;
use MarcoKoepfli\LaravelPatrol\Rules\UseResourceControllers;

it('reports string route actions', function () {
    $results = inspect(NoStringRouteActions::class, [
        'routes/web.php' => '<?php
use Illuminate\Support\Facades\Route;

Route::get("/users", "UserController@index");
Route::middleware("auth")->post("/users", "App\Http\Controllers\UserController@store");
Route::get("/posts", [PostController::class, "index"]);
Route::view("/about", "pages.about");',
    ]);

    expect($results)->toHaveCount(2)
        ->and($results[0]->suggestion)->toContain("[UserController::class, 'index']");
});

it('does not look at files without routes', function () {
    expect(inspect(NoStringRouteActions::class, [
        'app/Service.php' => '<?php $collection->get("key", "Foo@bar");',
    ]))->toBeEmpty();
});

it('reports crud routes registered one by one', function () {
    $results = inspect(UseResourceControllers::class, [
        'routes/web.php' => '<?php
use Illuminate\Support\Facades\Route;

Route::get("/posts", [PostController::class, "index"]);
Route::post("/posts", [PostController::class, "store"]);
Route::get("/posts/{post}", [PostController::class, "show"]);
Route::middleware("auth")->delete("/posts/{post}", [PostController::class, "destroy"]);',
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->message)->toBe('PostController registers index, store, show, destroy as separate routes')
        ->and($results[0]->line)->toBe(4);
});

it('ignores routes that are not resource actions', function () {
    expect(inspect(UseResourceControllers::class, [
        'routes/web.php' => '<?php
Route::get("/reports/sales", [ReportController::class, "sales"]);
Route::get("/reports/users", [ReportController::class, "users"]);
Route::get("/reports/export", [ReportController::class, "export"]);
Route::post("/reports/send", [ReportController::class, "send"]);
Route::get("/posts", [PostController::class, "index"]);
Route::get("/posts/{post}", [PostController::class, "show"]);
Route::resource("users", UserController::class);',
    ]))->toBeEmpty();
});

it('respects the min_actions option', function () {
    $files = [
        'routes/web.php' => '<?php
Route::get("/posts", [PostController::class, "index"]);
Route::get("/posts/{post}", [PostController::class, "show"]);',
    ];

    expect(inspect(UseResourceControllers::class, $files, ['min_actions' => 2]))->toHaveCount(1);
});
