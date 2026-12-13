<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoQueriesInBlade;
use MarcoKoepfli\LaravelPatrol\Rules\NoUnescapedRequestData;
use MarcoKoepfli\LaravelPatrol\Rules\UseBladeComponents;

it('reports unescaped request data', function (string $line) {
    expect(inspect(NoUnescapedRequestData::class, [
        'resources/views/search.blade.php' => "<h1>Search</h1>\n{$line}",
    ]))->toHaveCount(1);
})->with([
    '{!! request("q") !!}',
    '{!! $request->input("q") !!}',
    '{!! old("body") !!}',
    '{!! $_GET["q"] !!}',
    '{!! Request::get("q") !!}',
]);

it('allows escaped request data and other unescaped output', function (string $line) {
    expect(inspect(NoUnescapedRequestData::class, [
        'resources/views/search.blade.php' => $line,
    ]))->toBeEmpty();
})->with([
    '{{ request("q") }}',
    '{!! $post->html !!}',
    '{!! $requestedHtml !!}',
    '{{-- {!! request("q") !!} --}}',
]);

it('reports queries in blade views', function (string $line) {
    expect(inspect(NoQueriesInBlade::class, [
        'resources/views/users.blade.php' => $line,
    ]))->toHaveCount(1);
})->with([
    '@foreach (\App\Models\User::all() as $user)',
    '{{ App\Models\Post::where("published", true)->count() }}',
    '@php $rows = DB::table("users")->get(); @endphp',
]);

it('allows views without queries', function () {
    expect(inspect(NoQueriesInBlade::class, [
        'resources/views/users.blade.php' => "@foreach (\$users as \$user)\n{{ \$user->name }}\n@endforeach\n@can('create', App\\Models\\Post::class)",
    ]))->toBeEmpty();
});

it('reports @include', function () {
    $results = inspect(UseBladeComponents::class, [
        'resources/views/page.blade.php' => "@include('partials.header')\n@includeIf('partials.ad')\n@includeWhen(\$show, 'partials.note')\n<x-footer />",
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->message)->toBe("@include('partials.header') found");
});
