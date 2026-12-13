<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class NoExit extends AbstractRule
{
    public function id(): string
    {
        return 'no-exit';
    }

    public function description(): string
    {
        return 'exit() and die() kill the process before Laravel can finish the request.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('lifecycle');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        // exit codes are a normal thing in console commands
        foreach ($this->analyzer()->classes($ast) as $class) {
            if ($class->extends?->getLast() === 'Command') {
                return [];
            }
        }

        $violations = [];

        foreach ($this->analyzer()->findInstanceOf($ast, Node\Expr\Exit_::class) as $exit) {
            $violations[] = $this->violation(
                'exit() or die() used',
                $file,
                $exit,
                'Return a response, use abort() or throw an exception so middleware, terminating callbacks and Octane keep working.',
            );
        }

        return $violations;
    }
}
