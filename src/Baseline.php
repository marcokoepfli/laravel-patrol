<?php

namespace MarcoKoepfli\LaravelPatrol;

class Baseline
{
    /**
     * @param  array<string, int>  $entries
     */
    public function __construct(private array $entries = []) {}

    public static function load(string $path): self
    {
        if (! is_file($path)) {
            return new self;
        }

        $entries = [];

        foreach (json_decode((string) file_get_contents($path), true) ?: [] as $entry) {
            $entries[self::key($entry['rule'], $entry['file'], $entry['message'])] = (int) $entry['count'];
        }

        return new self($entries);
    }

    public static function write(string $path, ResultCollection $results): int
    {
        $entries = [];

        foreach ($results as $result) {
            $key = self::key($result->ruleId, $result->file, $result->message);

            $entries[$key] ??= [
                'rule' => $result->ruleId,
                'file' => $result->file,
                'message' => $result->message,
                'count' => 0,
            ];

            $entries[$key]['count']++;
        }

        file_put_contents($path, json_encode(array_values($entries), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        return count($results);
    }

    /**
     * Line numbers are not part of the key, so moving code around does not invalidate the baseline.
     */
    public function filter(ResultCollection $results): ResultCollection
    {
        $remaining = $this->entries;
        $filtered = new ResultCollection;

        foreach ($results as $result) {
            $key = self::key($result->ruleId, $result->file, $result->message);

            if (($remaining[$key] ?? 0) > 0) {
                $remaining[$key]--;

                continue;
            }

            $filtered->add($result);
        }

        return $filtered;
    }

    private static function key(string $rule, ?string $file, string $message): string
    {
        return $rule.'|'.$file.'|'.$message;
    }
}
