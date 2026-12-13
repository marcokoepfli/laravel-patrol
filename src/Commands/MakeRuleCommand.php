<?php

namespace MarcoKoepfli\LaravelPatrol\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;

class MakeRuleCommand extends GeneratorCommand
{
    protected $name = 'make:patrol-rule';

    protected $description = 'Create a new Patrol rule';

    protected $type = 'Patrol rule';

    protected function getStub(): string
    {
        return __DIR__.'/../../stubs/patrol-rule.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Patrol';
    }

    protected function buildClass($name): string
    {
        return str_replace('{{ id }}', Str::kebab(class_basename($name)), parent::buildClass($name));
    }
}
