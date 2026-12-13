<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoUnguardedModels;
use MarcoKoepfli\LaravelPatrol\Rules\PreventLazyLoading;
use MarcoKoepfli\LaravelPatrol\Rules\UseAttributeAccessors;

function model(string $body, string $extends = 'Model'): string
{
    return "<?php\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass Post extends {$extends}\n{\n{$body}\n}";
}

it('reports unguarded models', function () {
    $results = inspect(NoUnguardedModels::class, [
        'app/Models/Post.php' => model('    protected $guarded = [];'),
        'app/Models/Tag.php' => model('    protected $guarded = ["id"];'),
        'app/Models/User.php' => model('    protected $fillable = ["name"];'),
        'app/Support/Bag.php' => model('    protected $guarded = [];', 'Collection'),
        'app/Providers/AppServiceProvider.php' => '<?php Model::unguard();',
    ]);

    expect($results)->toHaveCount(2)
        ->and($results[0]->file)->toBe('app/Models/Post.php')
        ->and($results[1]->message)->toContain('unguard()');
});

it('reports old-style accessors and mutators', function () {
    $results = inspect(UseAttributeAccessors::class, [
        'app/Models/Post.php' => model('
    public function getFullTitleAttribute() {}

    public function setTitleAttribute($value) {}

    protected function slug(): Attribute {}

    public function getRouteKeyName() {}'),
    ]);

    expect($results)->toHaveCount(2)
        ->and($results[0]->suggestion)->toContain('fullTitle(): Attribute');
});

it('reports missing lazy loading protection once', function () {
    $results = inspect(PreventLazyLoading::class, [
        'app/Models/Post.php' => model(''),
        'app/Providers/AppServiceProvider.php' => '<?php class AppServiceProvider { public function boot() {} }',
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->file)->toBe('app/Providers/AppServiceProvider.php');
});

it('is satisfied by preventLazyLoading or shouldBeStrict', function (string $call) {
    expect(inspect(PreventLazyLoading::class, [
        'app/Models/Post.php' => model(''),
        'app/Providers/AppServiceProvider.php' => "<?php class AppServiceProvider { public function boot() { {$call}; } }",
    ]))->toBeEmpty();
})->with(['Model::shouldBeStrict()', 'Model::preventLazyLoading(! app()->isProduction())']);

it('does not ask for lazy loading protection without models', function () {
    expect(inspect(PreventLazyLoading::class, ['app/Service.php' => '<?php class Service {}']))->toBeEmpty();
});
