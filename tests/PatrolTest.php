<?php

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\Patrol;
use MarcoKoepfli\LaravelPatrol\Rules\AbstractRule;
use MarcoKoepfli\LaravelPatrol\Rules\NoDebugStatements;
use MarcoKoepfli\LaravelPatrol\Rules\NoEnvOutsideConfig;
use MarcoKoepfli\LaravelPatrol\Rules\NoExit;
use MarcoKoepfli\LaravelPatrol\Rules\UseBladeComponents;
use MarcoKoepfli\LaravelPatrol\SourceFile;

function patrol(array $files = [], array $config = []): Patrol
{
    return new Patrol(LaravelVersion::latest(), project($files), $config);
}

it('enables rules by preset', function (string $preset, int $count) {
    expect(patrol(config: ['preset' => $preset])->rules())->toHaveCount($count);
})->with([
    ['relaxed', 3],
    ['recommended', 10],
    ['strict', 16],
]);

it('gives every rule a unique id, a description and a docs url', function () {
    $rules = patrol()->availableRules();
    $ids = array_map(fn ($rule) => $rule->id(), $rules);

    expect(array_unique($ids))->toHaveCount(count($rules));

    foreach ($rules as $rule) {
        expect($rule->description())->not->toBeEmpty()
            ->and($rule->docsUrl(LaravelVersion::V13))->toStartWith('https://laravel.com/docs/13.x/');
    }
});

it('turns rules on and off through the config', function () {
    $patrol = patrol(config: [
        'preset' => 'relaxed',
        'rules' => [
            NoEnvOutsideConfig::class => false,
            UseBladeComponents::class => true,
        ],
    ]);

    $ids = array_map(fn ($rule) => $rule->id(), $patrol->rules());

    expect($ids)->not->toContain('no-env-outside-config')
        ->and($ids)->toContain('use-blade-components');
});

it('lets the config override the severity of a rule', function () {
    $results = patrol(
        ['app/Service.php' => '<?php dd(1);'],
        ['preset' => 'relaxed', 'rules' => [NoDebugStatements::class => ['severity' => 'info']]],
    )->run();

    expect($results->all()[0]->severity)->toBe(Severity::Info);
});

it('sorts results by file and line', function () {
    $results = patrol([
        'app/B.php' => "<?php\n\ndd(1);\nenv('A');",
        'app/A.php' => "<?php\nexit;\ndd(1);",
    ])->run();

    expect(array_map(fn ($r) => "{$r->file}:{$r->line}", $results->all()))
        ->toBe(['app/A.php:2', 'app/A.php:3', 'app/B.php:3', 'app/B.php:4']);
});

it('ignores violations marked with @patrol-ignore', function () {
    $results = patrol([
        'app/Service.php' => '<?php
// @patrol-ignore
dd(1);
dd(2); // @patrol-ignore
dd(3);',
        'resources/views/home.blade.php' => "{{-- @patrol-ignore --}}\n@dd(\$user)",
    ])->run();

    expect($results)->toHaveCount(1)
        ->and($results->all()[0]->line)->toBe(5);
});

it('can ignore specific rules only', function () {
    $results = patrol([
        'app/Service.php' => '<?php
// @patrol-ignore no-exit
dd(env("A")) || exit;
// @patrol-ignore no-exit, no-debug-statements
dd(env("B")) || exit;
// @patrol-ignore legacy code, will be removed
dd(env("C")) || exit;',
    ])->run();

    expect(array_map(fn ($r) => "{$r->line}:{$r->ruleId}", $results->all()))->toBe([
        '3:no-debug-statements',
        '3:no-env-outside-config',
        '5:no-env-outside-config',
    ]);
});

it('hides violations that are in the baseline', function () {
    $patrol = patrol(['app/Service.php' => "<?php\ndd(1);"]);

    file_put_contents($patrol->baselinePath(), json_encode([
        ['rule' => 'no-debug-statements', 'file' => 'app/Service.php', 'message' => 'Debug statement: dd()', 'count' => 1],
    ]));

    expect($patrol->run())->toHaveCount(0);

    file_put_contents($patrol->basePath().'/app/Service.php', "<?php\n\n\ndd(1);\ndd(2);\nexit;");

    $results = (new Patrol(LaravelVersion::latest(), $patrol->basePath()))->run();

    expect(array_map(fn ($r) => "{$r->line}:{$r->ruleId}", $results->all()))
        ->toBe(['5:no-debug-statements', '6:no-exit']);

    expect((new Patrol(LaravelVersion::latest(), $patrol->basePath()))->withoutBaseline()->run())->toHaveCount(3);
});

it('scans the configured paths only', function () {
    $files = [
        'app/Service.php' => '<?php dd(1);',
        'modules/Billing/Invoice.php' => '<?php dd(1);',
        'vendor/acme/Helper.php' => '<?php dd(1);',
    ];

    expect(patrol($files)->run())->toHaveCount(1)
        ->and(patrol($files, ['paths' => ['app', 'modules']])->run())->toHaveCount(2)
        ->and(patrol($files, ['paths' => ['app', 'modules'], 'exclude' => ['Billing']])->run())->toHaveCount(1);
});

it('respects excludes when no configured path exists', function () {
    $results = patrol([
        'vendor/acme/Helper.php' => '<?php dd(1);',
        'src/Service.php' => '<?php dd(1);',
    ], ['paths' => ['nope'], 'exclude' => ['vendor']])->run();

    expect($results)->toHaveCount(1)
        ->and($results->all()[0]->file)->toBe('src/Service.php');
});

it('can be narrowed down to single rules', function () {
    $rules = patrol(config: ['preset' => 'strict'])->only(['no-exit', 'no-superglobals'])->rules();

    expect($rules)->toHaveCount(2)
        ->and($rules[0])->toBeInstanceOf(NoExit::class);
});

it('reports files it could not parse', function () {
    $patrol = patrol([
        'app/Broken.php' => '<?php class { nope {{{',
        'app/Service.php' => '<?php dd(1);',
    ]);

    expect($patrol->run())->toHaveCount(1)
        ->and($patrol->problems())->toBe(['app/Broken.php has syntax errors and was skipped.']);
});

it('keeps going when a rule throws', function () {
    $patrol = patrol(
        ['app/Service.php' => '<?php dd(1);'],
        ['custom_rules' => [ExplodingRule::class]],
    );

    expect($patrol->run())->toHaveCount(1)
        ->and($patrol->problems())->toBe(['Rule exploding failed on app/Service.php: boom']);
});

class ExplodingRule extends AbstractRule
{
    public function id(): string
    {
        return 'exploding';
    }

    public function description(): string
    {
        return 'Throws on every file.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        throw new RuntimeException('boom');
    }
}
