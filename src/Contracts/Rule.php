<?php

namespace MarcoKoepfli\LaravelPatrol\Contracts;

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\ProjectContext;
use MarcoKoepfli\LaravelPatrol\Result;
use MarcoKoepfli\LaravelPatrol\SourceFile;

interface Rule
{
    /**
     * Unique identifier, e.g. 'no-env-outside-config'.
     */
    public function id(): string;

    public function description(): string;

    public function severity(): Severity;

    public function docsUrl(LaravelVersion $version): string;

    /**
     * Laravel versions this rule applies to. Empty means all.
     *
     * @return LaravelVersion[]
     */
    public function supportedVersions(): array;

    /**
     * @param  array<string, mixed>  $options
     */
    public function configure(array $options, LaravelVersion $version): void;

    /**
     * @return Result[]
     */
    public function check(SourceFile $file): array;

    /**
     * Called once after all files, for findings about the project as a whole.
     *
     * @return Result[]
     */
    public function finish(ProjectContext $context): array;
}
