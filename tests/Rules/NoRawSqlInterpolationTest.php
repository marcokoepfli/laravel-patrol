<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoRawSqlInterpolation;

it('reports variables inside raw sql', function (string $code) {
    $results = inspect(NoRawSqlInterpolation::class, [
        'app/Reports.php' => "<?php\nuse Illuminate\\Support\\Facades\\DB;\n{$code};",
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->line)->toBe(3);
})->with([
    'interpolation' => ['DB::select("select * from users where id = $id")'],
    'curly interpolation' => ['DB::statement("delete from users where id = {$user->id}")'],
    'concatenation' => ['DB::raw("count(*) as " . $alias)'],
    'whereRaw' => ['User::query()->whereRaw("price > $price")->get()'],
    'orderByRaw' => ['$query->orderByRaw("FIELD(id, " . implode(",", $ids) . ")")'],
    'request input' => ['$query->selectRaw("sum(" . request("column") . ")")'],
]);

it('reports chained calls on the line of the method', function () {
    $results = inspect(NoRawSqlInterpolation::class, [
        'app/Reports.php' => '<?php
return $query
    ->where("active", true)
    ->selectRaw("count(*) as $alias")
    ->orderByRaw("$column desc");',
    ]);

    expect(array_map(fn ($r) => $r->line, $results))->toBe([4, 5]);
});

it('does not choke on first-class callables', function () {
    expect(inspect(NoRawSqlInterpolation::class, [
        'app/Reports.php' => '<?php $raw = DB::raw(...); $where = $query->whereRaw(...); $fn = dd(...);',
    ]))->toBeEmpty();
});

it('allows bindings, literals and constants', function (string $code) {
    expect(inspect(NoRawSqlInterpolation::class, [
        'app/Reports.php' => "<?php\nuse Illuminate\\Support\\Facades\\DB;\n{$code};",
    ]))->toBeEmpty();
})->with([
    'bindings' => ['DB::select("select * from users where id = ?", [$id])'],
    'whereRaw bindings' => ['$query->whereRaw("price > ?", [$price])'],
    'literal' => ['DB::raw("count(*) as total")'],
    'constants' => ['DB::raw("count(*) as " . self::ALIAS . Foo::BAR)'],
    'variable only' => ['DB::select($sql)'],
    'query builder' => ['DB::table("users")->where("name", $name)->get()'],
]);
