<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class UseResourceControllers extends AbstractRule
{
    private const VERBS = ['get', 'post', 'put', 'patch', 'delete'];

    private const RESOURCE_ACTIONS = ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];

    public function id(): string
    {
        return 'use-resource-controllers';
    }

    public function description(): string
    {
        return 'Use Route::resource() instead of registering every CRUD route by hand.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('controllers#resource-controllers');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        if ($this->analyzer()->findStaticCalls($ast, 'Route') === []) {
            return [];
        }

        $calls = [
            ...$this->analyzer()->findStaticCalls($ast, 'Route', self::VERBS),
            ...$this->analyzer()->findMethodCalls($ast, self::VERBS),
        ];

        $actions = [];

        foreach ($calls as $call) {
            [$controller, $action] = $this->controllerAction($call);

            if (in_array($action, self::RESOURCE_ACTIONS, true)) {
                $actions[$controller][$action] ??= $call->getStartLine();
            }
        }

        $violations = [];
        $min = (int) $this->option('min_actions', 4);

        foreach ($actions as $controller => $lines) {
            if (count($lines) < $min) {
                continue;
            }

            $violations[] = $this->violation(
                "{$controller} registers ".implode(', ', array_keys($lines)).' as separate routes',
                $file,
                min($lines),
                "Use Route::resource() or Route::apiResource() for {$controller}, with only() or except() if needed.",
            );
        }

        return $violations;
    }

    /**
     * @return array{?string, ?string}
     */
    private function controllerAction(Node\Expr\CallLike $call): array
    {
        $action = $call->getArgs()[1]->value ?? null;

        if (! $action instanceof Node\Expr\Array_ || count($action->items) !== 2) {
            return [null, null];
        }

        [$controller, $method] = [$action->items[0]->value, $action->items[1]->value];

        if ($controller instanceof Node\Expr\ClassConstFetch
            && $controller->class instanceof Node\Name
            && $method instanceof Node\Scalar\String_) {
            return [$controller->class->getLast(), $method->value];
        }

        return [null, null];
    }
}
