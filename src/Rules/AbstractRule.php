<?php

namespace MarcoKoepfli\LaravelPatrol\Rules;

use MarcoKoepfli\LaravelPatrol\Analyzers\FileAnalyzer;
use MarcoKoepfli\LaravelPatrol\Contracts\Rule;
use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\ProjectContext;
use MarcoKoepfli\LaravelPatrol\Result;
use MarcoKoepfli\LaravelPatrol\SourceFile;
use PhpParser\Node;

abstract class AbstractRule implements Rule
{
    protected Severity $severity = Severity::Warning;

    /** @var array<string, mixed> */
    protected array $options = [];

    protected ?LaravelVersion $version = null;

    private ?FileAnalyzer $analyzer = null;

    public function severity(): Severity
    {
        return Severity::tryFrom((string) $this->option('severity', '')) ?? $this->severity;
    }

    public function supportedVersions(): array
    {
        return [];
    }

    public function configure(array $options, LaravelVersion $version): void
    {
        $this->options = $options;
        $this->version = $version;
    }

    public function check(SourceFile $file): array
    {
        if ($file->isBlade()) {
            return $this->checkBlade($file);
        }

        $ast = $file->ast();

        return $ast === null ? [] : $this->checkPhp($file, $ast);
    }

    public function finish(ProjectContext $context): array
    {
        return [];
    }

    /**
     * @param  list<Node\Stmt>  $ast
     * @return Result[]
     */
    protected function checkPhp(SourceFile $file, array $ast): array
    {
        return [];
    }

    /**
     * @return Result[]
     */
    protected function checkBlade(SourceFile $file): array
    {
        return [];
    }

    protected function analyzer(): FileAnalyzer
    {
        return $this->analyzer ??= new FileAnalyzer;
    }

    protected function option(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    protected function violation(
        string $message,
        SourceFile|string|null $file = null,
        Node|int|null $line = null,
        ?string $suggestion = null,
    ): Result {
        // a chained call starts on the line of its first receiver, the method name is what people look for
        if (($line instanceof Node\Expr\MethodCall || $line instanceof Node\Expr\NullsafeMethodCall) && $line->name instanceof Node\Identifier) {
            $line = $line->name;
        }

        return new Result(
            ruleId: $this->id(),
            message: $message,
            file: $file instanceof SourceFile ? $file->relativePath : $file,
            line: $line instanceof Node ? $line->getStartLine() : $line,
            severity: $this->severity(),
            docsUrl: $this->docsUrl($this->version ?? LaravelVersion::latest()),
            suggestion: $suggestion,
        );
    }

    protected function isController(Node\Stmt\Class_ $class): bool
    {
        return str_ends_with((string) $class->name, 'Controller')
            || ($class->extends && str_ends_with($class->extends->getLast(), 'Controller'));
    }

    protected function isModel(Node\Stmt\Class_ $class): bool
    {
        return $class->extends
            && in_array($class->extends->getLast(), ['Model', 'Authenticatable', 'Pivot', 'MorphPivot'], true);
    }
}
