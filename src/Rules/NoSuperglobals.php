<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class NoSuperglobals extends AbstractRule
{
    private const SUPERGLOBALS = ['_GET', '_POST', '_REQUEST', '_COOKIE', '_FILES', '_SESSION'];

    public function id(): string
    {
        return 'no-superglobals';
    }

    public function description(): string
    {
        return 'Use the Request and session APIs instead of PHP superglobals.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('requests#input');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];

        foreach ($this->analyzer()->findInstanceOf($ast, Node\Expr\Variable::class) as $variable) {
            if (! in_array($variable->name, self::SUPERGLOBALS, true)) {
                continue;
            }

            $violations[] = $this->violation(
                "Superglobal \${$variable->name} used",
                $file,
                $variable,
                'Read input through the Request object (or session()), so it works in tests, queues and Octane.',
            );
        }

        return $violations;
    }
}
