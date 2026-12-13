<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class NoQueriesInBlade extends AbstractRule
{
    public function id(): string
    {
        return 'no-queries-in-blade';
    }

    public function description(): string
    {
        return 'Views should receive their data, not query the database themselves.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('views#passing-data-to-views');
    }

    protected function checkBlade(SourceFile $file): array
    {
        $violations = [];

        foreach ($file->bladeLines() as $index => $line) {
            if (preg_match('/\bDB::\w+\s*\(|\\\\Models\\\\\w+::(?!class\b)\w+\s*\(/', $line)) {
                $violations[] = $this->violation('Database query inside a Blade view', $file, $index + 1, 'Load the data in the controller, a view composer or the component class and pass it to the view.');
            }
        }

        return $violations;
    }
}
