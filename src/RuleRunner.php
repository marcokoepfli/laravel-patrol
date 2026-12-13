<?php

namespace MarcoKoepfli\LaravelPatrol;

use MarcoKoepfli\LaravelPatrol\Contracts\Rule;

class RuleRunner
{
    /**
     * @param  Rule[]  $rules
     * @param  string[]  $knownRuleIds
     */
    public function __construct(
        private readonly array $rules,
        private readonly ProjectContext $context,
        private readonly array $knownRuleIds = [],
    ) {}

    /**
     * @return list<Rule>
     */
    public function applicableRules(): array
    {
        $version = $this->context->version();

        return array_values(array_filter($this->rules, function (Rule $rule) use ($version) {
            $supported = $rule->supportedVersions();

            return $supported === [] || in_array($version, $supported, true);
        }));
    }

    public function run(): ResultCollection
    {
        $rules = $this->applicableRules();
        $results = [];

        // one file at a time, so only a single AST is in memory
        foreach ($this->context->files() as $file) {
            foreach ($rules as $rule) {
                foreach ($rule->check($file) as $result) {
                    if (! $this->isSuppressed($result, $file)) {
                        $results[] = $result;
                    }
                }
            }

            $file->free();
        }

        foreach ($rules as $rule) {
            array_push($results, ...$rule->finish($this->context));
        }

        usort($results, fn (Result $a, Result $b) => [$a->file, $a->line, $a->ruleId] <=> [$b->file, $b->line, $b->ruleId]);

        $collection = new ResultCollection;
        $collection->merge($results);

        return $collection;
    }

    /**
     * A violation is suppressed by "@patrol-ignore" on its line or the line above,
     * optionally followed by the rule IDs it should apply to.
     */
    private function isSuppressed(Result $result, SourceFile $file): bool
    {
        if ($result->line === null) {
            return false;
        }

        $lines = $file->lines();

        $current = $lines[$result->line - 1] ?? '';
        $above = $lines[$result->line - 2] ?? '';

        // a trailing comment on the line above belongs to that line, not to this one
        if (! preg_match('/^\s*(\/\/|#|\/?\*|\{\{--|<!--)/', $above)) {
            $above = '';
        }

        foreach ([$current, $above] as $line) {
            if (! preg_match('/@patrol-ignore\b[ \t]*([a-z0-9\-, \t]*)/', $line, $match)) {
                continue;
            }

            $ids = array_intersect(preg_split('/[\s,]+/', trim($match[1])) ?: [], $this->knownRuleIds);

            if ($ids === [] || in_array($result->ruleId, $ids, true)) {
                return true;
            }
        }

        return false;
    }
}
