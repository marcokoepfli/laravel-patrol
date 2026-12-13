<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

it('lists all rules', function () {
    Artisan::call('patrol:rules');

    expect(Artisan::output())
        ->toContain('no-env-outside-config')
        ->toContain('use-blade-components')
        ->toContain('error');
});

it('creates a rule class', function () {
    $path = app_path('Patrol/NoTodoComments.php');
    File::delete($path);

    $this->artisan('make:patrol-rule NoTodoComments')->assertExitCode(0);

    expect(File::get($path))
        ->toContain('namespace App\Patrol;')
        ->toContain('class NoTodoComments extends AbstractRule')
        ->toContain("return 'no-todo-comments';");

    File::delete($path);
});
