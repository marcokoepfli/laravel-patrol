<?php

namespace MarcoKoepfli\LaravelPatrol;

use Illuminate\Container\Container;
use MarcoKoepfli\LaravelPatrol\Contracts\Rule;
use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Presets\RecommendedPreset;
use MarcoKoepfli\LaravelPatrol\Presets\RelaxedPreset;
use MarcoKoepfli\LaravelPatrol\Presets\StrictPreset;

class Patrol
{
    /** @var list<Rule> */
    private array $rules = [];

    private ProjectContext $context;

    private bool $useBaseline = true;

    /** @var list<string> */
    private array $problems = [];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly LaravelVersion $version,
        private readonly string $basePath,
        private readonly array $config = [],
    ) {
        $this->context = new ProjectContext(
            version: $this->version,
            basePath: $this->basePath,
            paths: $this->config['paths'] ?? ['app', 'routes', 'config', 'resources'],
            exclude: $this->config['exclude'] ?? ['vendor', 'node_modules', 'storage'],
        );

        $this->rules = $this->resolveRules();
    }

    public function run(): ResultCollection
    {
        $runner = $this->runner();
        $results = $runner->run();
        $this->problems = $runner->problems();

        return $this->useBaseline ? Baseline::load($this->baselinePath())->filter($results) : $results;
    }

    /**
     * @param  string|string[]  $ruleIds
     */
    public function only(string|array $ruleIds): static
    {
        $this->rules = array_values(array_filter(
            $this->rules,
            fn (Rule $rule) => in_array($rule->id(), (array) $ruleIds, true),
        ));

        return $this;
    }

    public function withoutBaseline(): static
    {
        $this->useBaseline = false;

        return $this;
    }

    public function baselinePath(): string
    {
        return $this->basePath.'/'.($this->config['baseline'] ?? 'patrol-baseline.json');
    }

    /**
     * Files or rules that could not be checked during the last run.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function version(): LaravelVersion
    {
        return $this->version;
    }

    /**
     * @return list<Rule>
     */
    public function rules(): array
    {
        return $this->rules;
    }

    /**
     * @return list<Rule>
     */
    public function applicableRules(): array
    {
        return $this->runner()->applicableRules();
    }

    /**
     * Every built-in and custom rule, whether it is enabled or not.
     *
     * @return list<Rule>
     */
    public function availableRules(): array
    {
        $classes = array_unique(array_merge((new StrictPreset)->rules(), $this->config['custom_rules'] ?? []));

        return array_map(fn (string $class) => $this->make($class), array_values($classes));
    }

    private function runner(): RuleRunner
    {
        $known = array_map(fn (Rule $rule) => $rule->id(), [...$this->availableRules(), ...$this->rules]);

        return new RuleRunner($this->rules, $this->context, $known);
    }

    /**
     * @return list<Rule>
     */
    private function resolveRules(): array
    {
        $preset = match ($this->config['preset'] ?? 'recommended') {
            'strict' => new StrictPreset,
            'relaxed' => new RelaxedPreset,
            default => new RecommendedPreset,
        };

        $classes = array_merge($preset->rules(), $this->config['custom_rules'] ?? []);

        foreach ($this->config['rules'] ?? [] as $class => $setting) {
            if ($setting === false) {
                $classes = array_diff($classes, [$class]);
            } elseif (! in_array($class, $classes, true)) {
                $classes[] = $class;
            }
        }

        return array_map(fn (string $class) => $this->make($class), array_values(array_unique($classes)));
    }

    private function make(string $class): Rule
    {
        $options = $this->config['rules'][$class] ?? [];

        /** @var Rule $rule */
        $rule = Container::getInstance()->make($class);
        $rule->configure(is_array($options) ? $options : [], $this->version);

        return $rule;
    }
}
