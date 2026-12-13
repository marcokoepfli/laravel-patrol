<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class NoStringRouteActions extends AbstractRule
{
    private const VERBS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'any', 'match'];

    public function id(): string
    {
        return 'no-string-route-actions';
    }

    public function description(): string
    {
        return "Reference controllers as [Controller::class, 'method'] instead of 'Controller@method'.";
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('controllers#basic-controllers');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        if ($this->analyzer()->findStaticCalls($ast, 'Route') === []) {
            return [];
        }

        $violations = [];

        $calls = [
            ...$this->analyzer()->findStaticCalls($ast, 'Route', self::VERBS),
            ...$this->analyzer()->findMethodCalls($ast, self::VERBS),
        ];

        foreach ($calls as $call) {
            foreach ($call->getArgs() as $arg) {
                if (! $arg->value instanceof Node\Scalar\String_ || ! preg_match('/^[\w\\\\]+@\w+$/', $arg->value->value)) {
                    continue;
                }

                [$controller, $method] = explode('@', $arg->value->value);

                $violations[] = $this->violation(
                    "String route action '{$arg->value->value}'",
                    $file,
                    $call,
                    "Use [{$controller}::class, '{$method}'] so the route survives refactoring and your IDE can follow it.",
                );
            }
        }

        return $violations;
    }
}
