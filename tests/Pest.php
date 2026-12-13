<?php

use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Patrol;
use MarcoKoepfli\LaravelPatrol\Result;
use MarcoKoepfli\LaravelPatrol\Tests\TestCase;

uses(TestCase::class)
    ->afterEach(function () {
        foreach (TestCase::$projects as $dir) {
            cleanDir($dir);
        }

        TestCase::$projects = [];
    })
    ->in(__DIR__);

/**
 * Creates a throwaway project from a [path => contents] map and returns its base path.
 *
 * @param  array<string, string>  $files
 */
function project(array $files = []): string
{
    $dir = sys_get_temp_dir().'/patrol-test-'.uniqid();
    mkdir($dir.'/app', 0777, true);

    foreach ($files as $path => $contents) {
        if (! is_dir(dirname($dir.'/'.$path))) {
            mkdir(dirname($dir.'/'.$path), 0777, true);
        }

        file_put_contents($dir.'/'.$path, $contents);
    }

    return TestCase::$projects[] = $dir;
}

/**
 * Runs a single rule against a project.
 *
 * @param  class-string  $rule
 * @param  array<string, string>  $files
 * @param  array<string, mixed>  $options
 * @return list<Result>
 */
function inspect(string $rule, array $files, array $options = []): array
{
    $patrol = new Patrol(LaravelVersion::latest(), project($files), [
        'preset' => 'strict',
        'rules' => [$rule => $options ?: true],
    ]);

    return $patrol->only((new $rule)->id())->run()->all();
}

function cleanDir(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getRealPath()) : unlink($file->getRealPath());
    }

    rmdir($dir);
}
