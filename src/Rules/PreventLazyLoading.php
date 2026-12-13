<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\ProjectContext;
use MarcoKoepfli\LaravelPatrol\SourceFile;

class PreventLazyLoading extends AbstractRule
{
    protected Severity $severity = Severity::Info;

    private bool $hasModels = false;

    private bool $isRestricted = false;

    public function id(): string
    {
        return 'prevent-lazy-loading';
    }

    public function description(): string
    {
        return 'Turn on Model::preventLazyLoading() or Model::shouldBeStrict() to catch N+1 queries during development.';
    }

    public function docsUrl(LaravelVersion $version): string
    {
        return $version->docsUrl('eloquent-relationships#preventing-lazy-loading');
    }

    protected function checkPhp(SourceFile $file, array $ast): array
    {
        $this->hasModels = $this->hasModels || array_filter($this->analyzer()->classes($ast), $this->isModel(...)) !== [];

        $this->isRestricted = $this->isRestricted
            || $this->analyzer()->findStaticCalls($ast, 'Model', ['preventLazyLoading', 'shouldBeStrict']) !== [];

        return [];
    }

    public function finish(ProjectContext $context): array
    {
        $missing = $this->hasModels && ! $this->isRestricted;
        $this->hasModels = $this->isRestricted = false;

        if (! $missing) {
            return [];
        }

        $provider = 'app/Providers/AppServiceProvider.php';

        return [$this->violation(
            'Lazy loading is not restricted',
            $context->file($provider) ? $provider : null,
            null,
            'Add Model::shouldBeStrict(! app()->isProduction()) to the boot() method of your AppServiceProvider.',
        )];
    }
}
