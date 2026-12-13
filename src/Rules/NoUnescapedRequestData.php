<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class NoUnescapedRequestData extends AbstractRule
{
    protected Severity $severity = Severity::Error;

    public function id(): string
    {
        return 'no-unescaped-request-data';
    }

    public function description(): string
    {
        return 'Request data echoed with {!! !!} is an XSS hole.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('blade#displaying-unescaped-data');
    }

    protected function checkBlade(SourceFile $file): array
    {
        $violations = [];

        foreach ($file->bladeLines() as $index => $line) {
            if (preg_match('/\{!!.*?(\$request\b|\brequest\s*\(|\bold\s*\(|\$_(GET|POST|REQUEST|COOKIE)\b|\bRequest::).*?!!\}/', $line)) {
                $violations[] = $this->violation('Request data is echoed unescaped', $file, $index + 1, 'Use {{ }} so the value is escaped.');
            }
        }

        return $violations;
    }
}
