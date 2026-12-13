<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class NoDebugStatements extends AbstractRule
{
    private const FUNCTIONS = ['dd', 'dump', 'ddd', 'ray', 'var_dump'];

    private const METHODS = ['dd', 'dump', 'ray'];

    protected Severity $severity = Severity::Error;

    public function id(): string
    {
        return 'no-debug-statements';
    }

    public function description(): string
    {
        return 'Debug calls like dd() and dump() must not be committed.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('helpers#method-dd');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];

        foreach ($this->analyzer()->findFunctionCalls($ast, self::FUNCTIONS) as $call) {
            $violations[] = $this->violation("Debug statement: {$call->name}()", $file, $call, 'Remove it before committing.');
        }

        foreach ($this->analyzer()->findMethodCalls($ast, self::METHODS) as $call) {
            $violations[] = $this->violation("Debug statement: ->{$call->name}()", $file, $call, 'Remove it before committing.');
        }

        return $violations;
    }

    protected function checkBlade(SourceFile $file): array
    {
        $violations = [];

        foreach ($file->bladeLines() as $index => $line) {
            if (preg_match('/@(dd|dump)\s*\(/', $line, $match)) {
                $violations[] = $this->violation("Debug statement: @{$match[1]}", $file, $index + 1, 'Remove it before committing.');
            }
        }

        return $violations;
    }
}
