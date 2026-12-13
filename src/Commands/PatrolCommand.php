<?php

namespace MarcoKoepfli\LaravelPatrol\Commands;

use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use MarcoKoepfli\LaravelPatrol\Baseline;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\Patrol;
use MarcoKoepfli\LaravelPatrol\Result;
use MarcoKoepfli\LaravelPatrol\ResultCollection;

class PatrolCommand extends Command
{
    protected $signature = 'patrol
        {paths?* : Only report violations in these files or directories}
        {--rule=* : Only run the given rule IDs}
        {--severity=warning : Minimum severity to report (error, warning, info)}
        {--fail-on=warning : Minimum severity that causes a non-zero exit code (error, warning, info)}
        {--format=text : Output format (text, json, github)}
        {--dirty : Only report violations in files with uncommitted changes}
        {--generate-baseline : Write all current violations to the baseline file}
        {--no-baseline : Ignore the baseline file}';

    protected $description = 'Check that your application follows Laravel conventions';

    public function handle(Patrol $patrol): int
    {
        $rules = $this->option('rule');

        if ($rules && $patrol->only($rules)->rules() === []) {
            $this->components->error('None of the given rules is enabled: '.implode(', ', $rules));

            return self::INVALID;
        }

        $minimum = Severity::tryFrom((string) $this->option('severity')) ?? Severity::Warning;

        if ($this->option('generate-baseline')) {
            $count = Baseline::write($patrol->baselinePath(), $patrol->withoutBaseline()->run()->atLeast($minimum));

            $this->components->info("Baseline with {$count} ".Str::plural('violation', $count).' written to '.basename($patrol->baselinePath()).'.');

            return self::SUCCESS;
        }

        if ($this->option('no-baseline')) {
            $patrol->withoutBaseline();
        }

        $paths = $this->paths($patrol);

        if ($paths === null) {
            $this->components->error('Could not read the changed files from git.');

            return self::INVALID;
        }

        $format = $this->option('format');

        if ($format === 'text') {
            $this->renderHeader($patrol);
        }

        $results = $patrol->run()->atLeast($minimum);

        if ($paths !== [] || $this->option('dirty')) {
            $results = $results->inPaths($paths);
        }

        match ($format) {
            'json' => $this->renderJson($patrol, $results),
            'github' => $this->renderGithub($patrol, $results),
            default => $this->renderText($patrol, $results),
        };

        $failOn = Severity::tryFrom((string) $this->option('fail-on')) ?? Severity::Warning;

        return $results->atLeast($failOn)->count() > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<string>|null
     */
    private function paths(Patrol $patrol): ?array
    {
        $basePath = str_replace('\\', '/', $patrol->basePath());

        $paths = array_map(
            fn (string $path) => ltrim(Str::after(str_replace('\\', '/', $path), $basePath), './'),
            $this->argument('paths'),
        );

        if (! $this->option('dirty')) {
            return $paths;
        }

        $changed = Process::path($patrol->basePath())->run('git diff --name-only --relative HEAD');
        $untracked = Process::path($patrol->basePath())->run('git ls-files --others --exclude-standard');

        if ($changed->failed() || $untracked->failed()) {
            return null;
        }

        $dirty = preg_split('/\R/', trim($changed->output()."\n".$untracked->output()), -1, PREG_SPLIT_NO_EMPTY);

        return array_merge($paths, $dirty ?: []);
    }

    private function renderHeader(Patrol $patrol): void
    {
        $version = InstalledVersions::getPrettyVersion('marcokoepfli/laravel-patrol') ?? 'dev';
        $laravel = $patrol->version()->value;
        $rules = count($patrol->applicableRules());

        $this->newLine();
        $this->line('  <fg=#FF2D20>██████╗  █████╗ ████████╗██████╗  ██████╗ ██╗</>');
        $this->line('  <fg=#FF4136>██╔══██╗██╔══██╗╚══██╔══╝██╔══██╗██╔═══██╗██║</>');
        $this->line('  <fg=#FF6F61>██████╔╝███████║   ██║   ██████╔╝██║   ██║██║</>');
        $this->line('  <fg=#FF8A7A>██╔═══╝ ██╔══██║   ██║   ██╔══██╗██║   ██║██║</>');
        $this->line('  <fg=#FF9A8B>██║     ██║  ██║   ██║   ██║  ██║╚██████╔╝███████╗</>');
        $this->line('  <fg=#FFB4A8>╚═╝     ╚═╝  ╚═╝   ╚═╝   ╚═╝  ╚═╝ ╚═════╝ ╚══════╝</>');
        $this->newLine();
        $this->line("  <fg=white;options=bold>{$version}</> <fg=#555>·</> <fg=#FF2D20;options=bold>Laravel {$laravel}</> <fg=#555>·</> <fg=white;options=bold>{$rules} ".Str::plural('rule', $rules).'</> <fg=#555>·</> <fg=#FF6F61>the Laravel way</>');
        $this->newLine();
    }

    private function renderText(Patrol $patrol, ResultCollection $results): void
    {
        foreach ($patrol->problems() as $problem) {
            $this->components->warn($problem);
        }

        if ($results->count() === 0) {
            $this->components->info('No violations found. Your app follows the Laravel way!');

            return;
        }

        foreach ($results->groupByFile() as $file => $fileResults) {
            $this->components->twoColumnDetail("<fg=white;options=bold>{$file}</>", '');

            foreach ($fileResults as $result) {
                $color = $result->severity->color();
                $label = $result->severity->label();

                $location = $result->line ? ":{$result->line}" : '';
                $this->line("  <fg={$color}>[{$label}]</> {$result->message}{$location} <fg=gray>({$result->ruleId})</>");

                if ($result->suggestion) {
                    $this->line("         <fg=gray>{$result->suggestion}</>");
                }

                if ($result->docsUrl) {
                    $this->line("         <fg=gray;href={$result->docsUrl}>Docs: {$result->docsUrl}</>");
                }
            }

            $this->newLine();
        }

        $this->renderSummary($results);
    }

    private function renderJson(Patrol $patrol, ResultCollection $results): void
    {
        $this->line(json_encode([
            'version' => $patrol->version()->value,
            'total' => $results->count(),
            'errors' => $results->bySeverity(Severity::Error)->count(),
            'warnings' => $results->bySeverity(Severity::Warning)->count(),
            'info' => $results->bySeverity(Severity::Info)->count(),
            'results' => $results->toArray(),
            'problems' => $patrol->problems(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Workflow commands that GitHub Actions turns into annotations on the pull request.
     */
    private function renderGithub(Patrol $patrol, ResultCollection $results): void
    {
        $escape = fn (string $value) => str_replace(['%', "\r", "\n"], ['%25', '%0D', '%0A'], $value);

        foreach ($patrol->problems() as $problem) {
            $this->line('::warning title=Patrol::'.$escape($problem));
        }

        foreach ($results as $result) {
            /** @var Result $result */
            $level = match ($result->severity) {
                Severity::Error => 'error',
                Severity::Warning => 'warning',
                Severity::Info => 'notice',
            };

            $properties = array_filter([
                'file' => $result->file,
                'line' => $result->line,
                'title' => "Patrol: {$result->ruleId}",
            ]);

            $properties = implode(',', array_map(fn ($value, $key) => "{$key}={$value}", $properties, array_keys($properties)));

            $this->line("::{$level} {$properties}::".$escape(trim("{$result->message}. {$result->suggestion}")));
        }
    }

    private function renderSummary(ResultCollection $results): void
    {
        $errors = $results->bySeverity(Severity::Error)->count();
        $warnings = $results->bySeverity(Severity::Warning)->count();
        $info = $results->bySeverity(Severity::Info)->count();

        $parts = [];
        if ($errors > 0) {
            $parts[] = "<fg=red>{$errors} ".Str::plural('error', $errors).'</>';
        }
        if ($warnings > 0) {
            $parts[] = "<fg=yellow>{$warnings} ".Str::plural('warning', $warnings).'</>';
        }
        if ($info > 0) {
            $parts[] = "<fg=blue>{$info} info</>";
        }

        $this->components->error("Found {$results->count()} ".Str::plural('violation', $results->count()).': '.implode(', ', $parts));
    }
}
