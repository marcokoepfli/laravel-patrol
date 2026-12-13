<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class NoEnvOutsideConfig extends AbstractRule
{
    private const SUGGESTION = 'Move this env() call to a config file and use config() to retrieve the value.';

    protected Severity $severity = Severity::Error;

    public function id(): string
    {
        return 'no-env-outside-config';
    }

    public function description(): string
    {
        return 'env() returns null once the config is cached. Only call it in config files.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('configuration#configuration-caching');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        foreach ((array) $this->option('config_paths', ['config']) as $path) {
            if ($file->isIn($path)) {
                return [];
            }
        }

        $violations = [];

        foreach ($this->analyzer()->findFunctionCalls($ast, 'env') as $call) {
            $violations[] = $this->violation('env() called outside of config files', $file, $call, self::SUGGESTION);
        }

        return $violations;
    }

    protected function checkBlade(SourceFile $file): array
    {
        $violations = [];

        foreach ($file->bladeLines() as $index => $line) {
            if (preg_match('/(?<![\w>:$@])env\s*\(/', $line)) {
                $violations[] = $this->violation('env() called in a Blade view', $file, $index + 1, self::SUGGESTION);
            }
        }

        return $violations;
    }
}
