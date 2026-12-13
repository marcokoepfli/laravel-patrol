<?php

use MarcoKoepfli\LaravelPatrol\Analyzers\FileAnalyzer;
use PhpParser\Node;

beforeEach(function () {
    $this->analyzer = new FileAnalyzer;
});

it('returns null for invalid code', function () {
    expect($this->analyzer->parse('<?php class { nope {{{'))->toBeNull()
        ->and($this->analyzer->parse('<?php echo "hello";'))->toHaveCount(1);
});

it('finds function calls case-insensitively', function () {
    $ast = $this->analyzer->parse('<?php
ENV("A");
env("B");
$foo->env("C");
"env(D)";');

    expect($this->analyzer->findFunctionCalls($ast, 'env'))->toHaveCount(2)
        ->and($this->analyzer->findFunctionCalls($ast, ['env', 'config']))->toHaveCount(2);
});

it('finds static calls by short class name', function () {
    $ast = $this->analyzer->parse('<?php
use Illuminate\Support\Facades\DB;

DB::select("x");
\DB::raw("y");
Cache::get("z");');

    expect($this->analyzer->findStaticCalls($ast, 'DB'))->toHaveCount(2)
        ->and($this->analyzer->findStaticCalls($ast, 'DB', 'raw'))->toHaveCount(1)
        ->and($this->analyzer->findStaticCalls($ast, null, ['get', 'raw']))->toHaveCount(2);
});

it('finds method calls on any receiver', function () {
    $ast = $this->analyzer->parse('<?php
$request->validate([]);
request()->validate([]);
$user?->validate();
$request->all();');

    expect($this->analyzer->findMethodCalls($ast, 'validate'))->toHaveCount(3);
});

it('counts statements including nested ones', function () {
    $ast = $this->analyzer->parse('<?php
class Foo {
    public function bar() {
        try {
            if ($a) {
                $b = 1;
            } elseif ($c) {
                $b = 2;
            } else {
                $b = 3;
            }
        } catch (Exception $e) {
            report($e);
        } finally {
            $done = true;
        }

        switch ($b) {
            case 1:
                return "one";
        }

        return $b;
    }

    abstract public function baz();
}');

    [$bar, $baz] = $this->analyzer->findInstanceOf($ast, Node\Stmt\ClassMethod::class);

    expect($this->analyzer->countStatements($bar))->toBe(10)
        ->and($this->analyzer->countStatements($baz))->toBe(0);
});
