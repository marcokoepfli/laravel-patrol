<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

class NoUnguardedModels extends AbstractRule
{
    public function id(): string
    {
        return 'no-unguarded-models';
    }

    public function description(): string
    {
        return 'Models without mass assignment protection accept any attribute.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('eloquent#mass-assignment');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];

        foreach ($this->analyzer()->classes($ast) as $class) {
            if (! $this->isModel($class)) {
                continue;
            }

            foreach ($class->getProperties() as $property) {
                $default = $property->props[0]->default;

                if ((string) $property->props[0]->name === 'guarded' && $default instanceof Node\Expr\Array_ && $default->items === []) {
                    $violations[] = $this->violation(
                        "{$class->name} is unguarded (\$guarded = [])",
                        $file,
                        $property,
                        'List the assignable attributes in $fillable.',
                    );
                }
            }
        }

        foreach ($this->analyzer()->findStaticCalls($ast, null, 'unguard') as $call) {
            $violations[] = $this->violation(
                'Mass assignment protection disabled with unguard()',
                $file,
                $call,
                'List the assignable attributes in $fillable.',
            );
        }

        return $violations;
    }
}
