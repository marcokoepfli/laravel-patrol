<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class UseBladeComponents extends AbstractRule
{
    protected Severity $severity = Severity::Info;

    public function id(): string
    {
        return 'use-blade-components';
    }

    public function description(): string
    {
        return 'Prefer Blade components over @include.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('blade#components');
    }

    protected function checkBlade(SourceFile $file): array
    {
        $violations = [];

        foreach ($file->bladeLines() as $index => $line) {
            // @includeIf, @includeWhen & co. are conditional and usually intentional
            if (! preg_match('/@include\s*\(\s*(?:[\'"]([^\'"]+)[\'"])?/', $line, $match)) {
                continue;
            }

            $violations[] = $this->violation(
                isset($match[1]) ? "@include('{$match[1]}') found" : '@include directive found',
                $file,
                $index + 1,
                'A Blade component (<x-name />) gives you props, slots and a clear interface.',
            );
        }

        return $violations;
    }
}
