<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class NoRawSqlInterpolation extends AbstractRule
{
    private const DB_METHODS = ['raw', 'select', 'selectOne', 'scalar', 'insert', 'update', 'delete', 'statement', 'unprepared'];

    private const BUILDER_METHODS = [
        'whereRaw', 'orWhereRaw', 'selectRaw', 'havingRaw', 'orHavingRaw', 'orderByRaw', 'groupByRaw', 'fromRaw',
    ];

    public function id(): string
    {
        return 'no-raw-sql-interpolation';
    }

    public function description(): string
    {
        return 'Variables interpolated or concatenated into raw SQL can open the door to SQL injection.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('queries#raw-expressions');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];

        $calls = [
            ...$this->analyzer()->findStaticCalls($ast, 'DB', self::DB_METHODS),
            ...$this->analyzer()->findMethodCalls($ast, self::BUILDER_METHODS),
        ];

        foreach ($calls as $call) {
            $sql = $call->getArgs()[0]->value ?? null;

            if ($sql && $this->containsVariables($sql)) {
                $violations[] = $this->violation(
                    "Variable inside raw SQL in {$call->name}()",
                    $file,
                    $call,
                    'Bind values with ? placeholders. Column names cannot be bound, never take them from user input.',
                );
            }
        }

        return $violations;
    }

    private function containsVariables(Node\Expr $expr): bool
    {
        if ($expr instanceof Node\Scalar\InterpolatedString) {
            return true;
        }

        if ($expr instanceof Node\Expr\BinaryOp\Concat) {
            return $this->isDynamic($expr->left) || $this->isDynamic($expr->right);
        }

        return false;
    }

    private function isDynamic(Node\Expr $expr): bool
    {
        if ($expr instanceof Node\Expr\BinaryOp\Concat) {
            return $this->isDynamic($expr->left) || $this->isDynamic($expr->right);
        }

        return ! $expr instanceof Node\Scalar\String_
            && ! $expr instanceof Node\Scalar\Int_
            && ! $expr instanceof Node\Expr\ConstFetch
            && ! $expr instanceof Node\Expr\ClassConstFetch;
    }
}
