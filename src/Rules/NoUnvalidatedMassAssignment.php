<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class NoUnvalidatedMassAssignment extends AbstractRule
{
    private const METHODS = ['create', 'forceCreate', 'update', 'fill', 'forceFill', 'insert', 'firstOrCreate', 'updateOrCreate'];

    public function id(): string
    {
        return 'no-unvalidated-mass-assignment';
    }

    public function description(): string
    {
        return 'Do not pass $request->all() into create(), update() or fill().';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('validation#working-with-validated-input');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];

        $calls = [
            ...$this->analyzer()->findMethodCalls($ast, self::METHODS),
            ...$this->analyzer()->findStaticCalls($ast, null, self::METHODS),
        ];

        foreach ($calls as $call) {
            // Request::create() builds a request, it is not a model
            if ($call instanceof Node\Expr\StaticCall && $call->class instanceof Node\Name && str_ends_with($call->class->getLast(), 'Request')) {
                continue;
            }

            $position = in_array($call->name->name, ['firstOrCreate', 'updateOrCreate'], true) ? 1 : 0;
            $attributes = $call->getArgs()[$position]->value ?? null;

            if ($attributes && $this->isAllRequestInput($attributes)) {
                $violations[] = $this->violation(
                    "All request input passed to {$call->name}()",
                    $file,
                    $call,
                    'Use $request->validated(), or pick the fields with $request->safe()->only().',
                );
            }
        }

        return $violations;
    }

    private function isAllRequestInput(Node\Expr $expr): bool
    {
        if (! $expr instanceof Node\Expr\MethodCall && ! $expr instanceof Node\Expr\StaticCall) {
            return false;
        }

        $method = $expr->name instanceof Node\Identifier ? $expr->name->name : null;

        if ($method !== 'all' && ! ($method === 'input' && $expr->getArgs() === [])) {
            return false;
        }

        if ($expr instanceof Node\Expr\StaticCall) {
            return $expr->class instanceof Node\Name && $expr->class->getLast() === 'Request';
        }

        $receiver = $expr->var;

        return ($receiver instanceof Node\Expr\Variable && $receiver->name === 'request')
            || ($receiver instanceof Node\Expr\FuncCall && $receiver->name instanceof Node\Name && $receiver->name->toLowerString() === 'request');
    }
}
