<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class UseAttributeAccessors extends AbstractRule
{
    protected Severity $severity = Severity::Info;

    public function id(): string
    {
        return 'use-attribute-accessors';
    }

    public function description(): string
    {
        return 'Define accessors and mutators with Attribute::make() instead of getXAttribute()/setXAttribute().';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('eloquent-mutators#accessors-and-mutators');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];

        foreach ($this->analyzer()->classes($ast) as $class) {
            if (! $this->isModel($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if (! preg_match('/^(get|set)([A-Z]\w*)Attribute$/', $method->name->name, $match)) {
                    continue;
                }

                $name = lcfirst($match[2]);

                $violations[] = $this->violation(
                    'Old-style '.($match[1] === 'get' ? 'accessor' : 'mutator')." {$method->name}()",
                    $file,
                    $method,
                    "Define a protected {$name}(): Attribute method that returns Attribute::make().",
                );
            }
        }

        return $violations;
    }
}
