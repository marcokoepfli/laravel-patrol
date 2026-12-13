<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class NoBusinessLogicInControllers extends AbstractRule
{
    public function id(): string
    {
        return 'no-business-logic-in-controllers';
    }

    public function description(): string
    {
        return 'Keep controller methods short and move business logic into actions or services.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('controllers');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $violations = [];
        $max = (int) $this->option('max_statements', 10);

        foreach ($this->analyzer()->classes($ast) as $class) {
            if (! $this->isController($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if (! $method->isPublic() || in_array($method->name->name, ['__construct', 'middleware'], true)) {
                    continue;
                }

                $count = $this->analyzer()->countStatements($method);

                if ($count > $max) {
                    $violations[] = $this->violation(
                        "Method {$method->name}() has {$count} statements (max: {$max})",
                        $file,
                        $method,
                        'Extract the logic into an action or service class.',
                    );
                }
            }
        }

        return $violations;
    }
}
