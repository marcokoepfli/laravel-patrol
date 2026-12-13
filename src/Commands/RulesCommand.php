<?php

namespace MarcoKoepfli\LaravelPatrol\Commands;

use Illuminate\Console\Command;
use MarcoKoepfli\LaravelPatrol\Contracts\Rule;
use MarcoKoepfli\LaravelPatrol\Patrol;

class RulesCommand extends Command
{
    protected $signature = 'patrol:rules';

    protected $description = 'List all Patrol rules and whether they are enabled';

    public function handle(Patrol $patrol): int
    {
        $enabled = array_map(fn (Rule $rule) => $rule->id(), $patrol->rules());

        $rows = array_map(fn (Rule $rule) => [
            in_array($rule->id(), $enabled, true) ? '<fg=green>✓</>' : '<fg=gray>-</>',
            $rule->id(),
            "<fg={$rule->severity()->color()}>{$rule->severity()->value}</>",
            $rule->description(),
        ], $patrol->availableRules());

        $this->table(['', 'Rule', 'Severity', 'Description'], $rows);

        return self::SUCCESS;
    }
}
