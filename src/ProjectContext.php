<?php

namespace MarcoKoepfli\LaravelPatrol;

use MarcoKoepfli\LaravelPatrol\Analyzers\FileAnalyzer;
use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use Symfony\Component\Finder\Finder;

class ProjectContext
{
    /** @var array<string, SourceFile>|null */
    private ?array $files = null;

    private readonly string $resolvedBasePath;

    private readonly FileAnalyzer $analyzer;

    /**
     * @param  string[]  $paths
     * @param  string[]  $exclude
     */
    public function __construct(
        private readonly LaravelVersion $version,
        private readonly string $basePath,
        private readonly array $paths,
        private readonly array $exclude,
    ) {
        $this->resolvedBasePath = $this->normalize(realpath($this->basePath) ?: $this->basePath);
        $this->analyzer = new FileAnalyzer;
    }

    public function version(): LaravelVersion
    {
        return $this->version;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function analyzer(): FileAnalyzer
    {
        return $this->analyzer;
    }

    /**
     * Every PHP and Blade file in the configured paths, keyed by relative path.
     *
     * @return array<string, SourceFile>
     */
    public function files(): array
    {
        if ($this->files !== null) {
            return $this->files;
        }

        $directories = array_filter(
            array_map(fn (string $path) => $this->basePath.'/'.$path, $this->paths),
            'is_dir',
        );

        $finder = (new Finder)->files()->name('*.php')->sortByName()->in($directories ?: $this->basePath);

        foreach ($this->exclude as $excluded) {
            $finder->notPath($excluded);
        }

        $this->files = [];

        foreach ($finder as $file) {
            $relativePath = $this->relativePath($file->getPathname());
            $this->files[$relativePath] = new SourceFile($file->getPathname(), $relativePath, $this->analyzer);
        }

        return $this->files;
    }

    /**
     * @return list<SourceFile>
     */
    public function phpFiles(): array
    {
        return array_values(array_filter($this->files(), fn (SourceFile $file) => ! $file->isBlade()));
    }

    /**
     * @return list<SourceFile>
     */
    public function bladeFiles(): array
    {
        return array_values(array_filter($this->files(), fn (SourceFile $file) => $file->isBlade()));
    }

    public function file(string $relativePath): ?SourceFile
    {
        return $this->files()[$relativePath] ?? null;
    }

    public function exists(string $relativePath): bool
    {
        return file_exists($this->basePath.'/'.$relativePath);
    }

    public function relativePath(string $fullPath): string
    {
        $resolved = $this->normalize(realpath($fullPath) ?: $fullPath);

        if (str_starts_with($resolved, $this->resolvedBasePath)) {
            $resolved = substr($resolved, strlen($this->resolvedBasePath));
        }

        return ltrim($resolved, '/');
    }

    private function normalize(string $path): string
    {
        return str_replace('\\', '/', $path);
    }
}
