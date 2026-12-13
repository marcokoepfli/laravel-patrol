<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class UseFormRequests extends AbstractRule
{
    public function id(): string
    {
        return 'use-form-requests';
    }

    public function description(): string
    {
        return 'Larger inline validation in controllers belongs in a Form Request.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('validation#form-request-validation');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];
        $max = (int) $this->option('max_inline_rules', 4);

        foreach ($this->analyzer()->classes($ast) as $class) {
            if (! $this->isController($class)) {
                continue;
            }

            $calls = [
                ...$this->analyzer()->findMethodCalls($class, ['validate', 'validateWithBag']),
                ...$this->analyzer()->findStaticCalls($class, 'Validator', 'make'),
            ];

            foreach ($calls as $call) {
                $count = $this->countRules($call);

                if ($count > $max) {
                    $violations[] = $this->violation(
                        "Inline validation with {$count} rules (max: {$max})",
                        $file,
                        $call,
                        'Extract it to a Form Request: php artisan make:request',
                    );
                }
            }
        }

        return $violations;
    }

    /**
     * The rules are the first array argument with string keys, wherever it sits:
     * $request->validate([...]), $this->validate($request, [...]), Validator::make($data, [...]).
     */
    private function countRules(Node\Expr\CallLike $call): int
    {
        foreach ($call->getArgs() as $arg) {
            if (! $arg->value instanceof Node\Expr\Array_) {
                continue;
            }

            $keyed = array_filter($arg->value->items, fn ($item) => $item->key instanceof Node\Scalar\String_);

            if ($keyed !== []) {
                return count($keyed);
            }
        }

        return 0;
    }
}
