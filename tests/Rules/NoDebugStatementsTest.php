<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoDebugStatements;

it('reports debug functions', function (string $call) {
    $results = inspect(NoDebugStatements::class, [
        'app/Service.php' => "<?php\n{$call};",
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->line)->toBe(2);
})->with(['dd($user)', 'dump($user)', 'ddd($user)', 'ray($user)', 'var_dump($user)', '\dd($user)']);

it('reports chained dd() and dump()', function () {
    $results = inspect(NoDebugStatements::class, [
        'app/Service.php' => '<?php
User::query()->where("active", true)->dd();
collect([1, 2])->dump()->sum();',
    ]);

    expect($results)->toHaveCount(2);
});

it('reports @dd and @dump in blade', function () {
    $results = inspect(NoDebugStatements::class, [
        'resources/views/home.blade.php' => "<div>\n@dd(\$user)\n@dump(\$posts)\n{{-- @dd(\$old) --}}\n</div>",
    ]);

    expect($results)->toHaveCount(2)
        ->and($results[0]->line)->toBe(2);
});

it('does not report lookalikes', function () {
    expect(inspect(NoDebugStatements::class, [
        'app/Service.php' => '<?php
$dumper->dumpAll();
add($a);
$text = "dd()";',
    ]))->toBeEmpty();
});
