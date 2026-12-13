<?php

namespace MarcoKoepfli\LaravelPatrol\Tests;

use MarcoKoepfli\LaravelPatrol\PatrolServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    /** @var list<string> */
    public static array $projects = [];

    protected function getPackageProviders($app)
    {
        return [
            PatrolServiceProvider::class,
        ];
    }
}
