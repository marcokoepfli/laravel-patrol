<?php

namespace MarcoKoepfli\LaravelPatrol\Commands;

use Composer\InstalledVersions;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use MarcoKoepfli\LaravelPatrol\Enums\Severity;
use MarcoKoepfli\LaravelPatrol\Patrol;
use MarcoKoepfli\LaravelPatrol\ResultCollection;

class PatrolCommand extends Command
{
    protected $signature = 'patrol
        {--rule= : Run a specific rule by ID}
        {--severity=warning : Minimum severity to report (error, warning, info)}
        {--fail-on=error : Minimum severity that causes a non-zero exit code (error, warning, info)}
        {--format=text : Output format (text, json)}';

    protected $description = 'Check your Laravel application follows conventions and best practices';

    public function handle(Patrol $patrol): int
    {
        $rule = $this->option('rule');

        if ($rule && $patrol->only($rule)->rules() === []) {
            $this->components->error("Rule [{$rule}] is not enabled or does not exist.");

            return self::INVALID;
        }

        $json = $this->option('format') === 'json';

        if (! $json) {
            $this->renderHeader($patrol);
        }

        $minimum = Severity::tryFrom((string) $this->option('severity')) ?? Severity::Warning;
        $results = $patrol->run()->atLeast($minimum);

        $json ? $this->renderJson($patrol, $results) : $this->renderText($results);

        $failOn = Severity::tryFrom((string) $this->option('fail-on')) ?? Severity::Error;

        return $results->atLeast($failOn)->count() > 0 ? self::FAILURE : self::SUCCESS;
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

    private function renderText(ResultCollection $results): void
    {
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
                $this->line("  <fg={$color}>[{$label}]</> {$result->message}{$location}");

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
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function renderSummary(ResultCollection $results): void
    {
        $errors = $results->bySeverity(Severity::Error)->count();
        $warnings = $results->bySeverity(Severity::Warning)->count();
        $info = $results->bySeverity(Severity::Info)->count();

        $parts = [];
        if ($errors > 0) {
            $parts[] = "<fg=red>{$errors} error(s)</>";
        }
        if ($warnings > 0) {
            $parts[] = "<fg=yellow>{$warnings} warning(s)</>";
        }
        if ($info > 0) {
            $parts[] = "<fg=blue>{$info} info</>";
        }

        $this->components->error("Found {$results->count()} violation(s): ".implode(', ', $parts));
    }
}
