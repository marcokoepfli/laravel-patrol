<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use MarcoKoepfli\LaravelPatrol\Enums\LaravelVersion;
use MarcoKoepfli\LaravelPatrol\Patrol;

function usePatrol(array $files, array $config = []): string
{
    $dir = project($files);

    app()->bind(Patrol::class, fn () => new Patrol(LaravelVersion::V13, $dir, $config));

    return $dir;
}

function patrolJson(array $arguments = []): array
{
    Artisan::call('patrol', ['--format' => 'json'] + $arguments);

    return json_decode(Artisan::output(), true);
}

it('passes on a clean project', function () {
    usePatrol(['app/Service.php' => '<?php return config("app.key");']);

    $this->artisan('patrol')
        ->expectsOutputToContain('Laravel 13')
        ->expectsOutputToContain('No violations found')
        ->assertExitCode(0);
});

it('prints violations with rule id, suggestion and docs link', function () {
    usePatrol(['app/Service.php' => "<?php\nreturn env('APP_KEY');"]);

    $exitCode = Artisan::call('patrol');

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())
        ->toContain('env() called outside of config files:2 (no-env-outside-config)')
        ->toContain('Move this env() call to a config file')
        ->toContain('https://laravel.com/docs/13.x/configuration')
        ->toContain('Found 1 violation: 1 error');
});

it('hides info by default and shows it with --severity=info', function () {
    usePatrol(['resources/views/home.blade.php' => "@include('partials.nav')"], ['preset' => 'strict']);

    $this->artisan('patrol')->expectsOutputToContain('No violations found')->assertExitCode(0);
    $this->artisan('patrol --severity=info')->expectsOutputToContain("@include('partials.nav')")->assertExitCode(0);
    $this->artisan('patrol --severity=info --fail-on=info')->assertExitCode(1);
});

it('fails on warnings by default and lets --fail-on raise the bar', function () {
    usePatrol(['app/Service.php' => '<?php exit;']);

    $this->artisan('patrol')->assertExitCode(1);
    $this->artisan('patrol --fail-on=error')->assertExitCode(0);
});

it('runs only the given rules', function () {
    usePatrol(['app/Service.php' => "<?php\ndd(env('A'));\nexit;"]);

    $this->artisan('patrol --rule=no-exit')
        ->expectsOutputToContain('1 rule ')
        ->expectsOutputToContain('Found 1 violation')
        ->assertExitCode(1);

    $output = patrolJson(['--rule' => ['no-exit', 'no-debug-statements']]);

    expect($output['total'])->toBe(2)
        ->and(array_column($output['results'], 'rule'))->toBe(['no-debug-statements', 'no-exit']);
});

it('fails for unknown rules', function () {
    usePatrol([]);

    $this->artisan('patrol --rule=does-not-exist')
        ->expectsOutputToContain('does-not-exist')
        ->assertExitCode(2);
});

it('outputs json', function () {
    usePatrol(['app/Service.php' => "<?php\ndd(1);"]);

    $output = patrolJson();

    expect($output)->toMatchArray(['version' => 13, 'total' => 1, 'errors' => 1, 'warnings' => 0, 'info' => 0, 'problems' => []])
        ->and($output['results'][0])->toMatchArray([
            'rule' => 'no-debug-statements',
            'file' => 'app/Service.php',
            'line' => 2,
            'severity' => 'error',
        ]);
});

it('outputs github annotations', function () {
    usePatrol(['app/Service.php' => "<?php\ndd(1);\nexit;"]);

    Artisan::call('patrol', ['--format' => 'github']);

    expect(Artisan::output())
        ->toContain('::error file=app/Service.php,line=2,title=Patrol: no-debug-statements::Debug statement: dd(). Remove it before committing.')
        ->toContain('::warning file=app/Service.php,line=3,title=Patrol: no-exit::');
});

it('limits the report to the given paths', function () {
    $dir = usePatrol([
        'app/Models/User.php' => '<?php dd(1);',
        'app/Services/Mailer.php' => '<?php dd(1);',
        'app/Services/Sms.php' => '<?php dd(1);',
    ]);

    expect(patrolJson(['paths' => ['app/Services']])['total'])->toBe(2)
        ->and(patrolJson(['paths' => ['app/Models/User.php', $dir.'/app/Services/Sms.php']])['total'])->toBe(2)
        ->and(patrolJson(['paths' => ['app/Serv']])['total'])->toBe(0);
});

it('limits the report to uncommitted files with --dirty', function () {
    usePatrol([
        'app/Clean.php' => '<?php dd(1);',
        'app/Changed.php' => '<?php dd(1);',
        'app/New.php' => '<?php dd(1);',
    ]);

    Process::fake([
        'git diff *' => Process::result("app/Changed.php\n"),
        'git ls-files *' => Process::result("app/New.php\n"),
    ]);

    expect(array_column(patrolJson(['--dirty' => true])['results'], 'file'))->toBe(['app/Changed.php', 'app/New.php']);
});

it('reports nothing with --dirty on a clean working tree', function () {
    usePatrol(['app/Clean.php' => '<?php dd(1);']);

    Process::fake(['*' => Process::result('')]);

    $this->artisan('patrol --dirty')->expectsOutputToContain('No violations found')->assertExitCode(0);
});

it('fails with --dirty outside of a git repository', function () {
    usePatrol([]);

    Process::fake(['*' => Process::result(errorOutput: 'fatal: not a git repository', exitCode: 128)]);

    $this->artisan('patrol --dirty')->assertExitCode(2);
});

it('generates a baseline and respects it afterwards', function () {
    $dir = usePatrol(['app/Service.php' => "<?php\ndd(1);\ndd(2);"]);

    $this->artisan('patrol --generate-baseline')
        ->expectsOutputToContain('Baseline with 2 violations written to patrol-baseline.json')
        ->assertExitCode(0);

    expect(json_decode(file_get_contents($dir.'/patrol-baseline.json'), true))->toBe([
        ['rule' => 'no-debug-statements', 'file' => 'app/Service.php', 'message' => 'Debug statement: dd()', 'count' => 2],
    ]);

    $this->artisan('patrol')->assertExitCode(0);
    $this->artisan('patrol --no-baseline')->assertExitCode(1);

    file_put_contents($dir.'/app/Service.php', "<?php\ndd(1);\ndd(2);\ndd(3);");

    expect(patrolJson()['total'])->toBe(1);
});

it('mentions files it had to skip', function () {
    usePatrol(['app/Broken.php' => '<?php class { nope {{{']);

    $this->artisan('patrol')
        ->expectsOutputToContain('app/Broken.php has syntax errors and was skipped.')
        ->assertExitCode(0);

    expect(patrolJson()['problems'])->toBe(['app/Broken.php has syntax errors and was skipped.']);
});
