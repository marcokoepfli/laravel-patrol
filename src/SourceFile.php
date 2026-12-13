<?php

namespace MarcoKoepfli\LaravelPatrol;

use MarcoKoepfli\LaravelPatrol\Analyzers\FileAnalyzer;
use PhpParser\Node;

class SourceFile
{
    private ?string $code = null;

    /** @var list<Node\Stmt>|null|false */
    private array|null|false $ast = false;

    public function __construct(
        public readonly string $path,
        public readonly string $relativePath,
        private readonly FileAnalyzer $analyzer,
    ) {}

    public function code(): string
    {
        return $this->code ??= (string) file_get_contents($this->path);
    }

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        return preg_split('/\R/', $this->code()) ?: [];
    }

    /**
     * Null when the file is a Blade view or has syntax errors.
     *
     * @return list<Node\Stmt>|null
     */
    public function ast(): ?array
    {
        if ($this->ast === false) {
            $this->ast = $this->isBlade() ? null : $this->analyzer->parse($this->code());
        }

        return $this->ast;
    }

    public function free(): void
    {
        $this->code = null;
        $this->ast = false;
    }

    public function isBlade(): bool
    {
        return str_ends_with($this->path, '.blade.php');
    }

    public function isIn(string $directory): bool
    {
        return str_starts_with($this->relativePath, rtrim($directory, '/').'/');
    }

    /**
     * Lines of a Blade view with comments and @verbatim blocks blanked out.
     *
     * @return list<string>
     */
    public function bladeLines(): array
    {
        $blank = fn (array $match) => preg_replace('/[^\r\n]/', ' ', $match[0]);

        $code = preg_replace_callback('/\{\{--.*?--\}\}/s', $blank, $this->code());
        $code = preg_replace_callback('/@verbatim.*?@endverbatim/s', $blank, (string) $code);

        return preg_split('/\R/', (string) $code) ?: [];
    }
}
