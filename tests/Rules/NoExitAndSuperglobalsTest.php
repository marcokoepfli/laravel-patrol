<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoExit;
use MarcoKoepfli\LaravelPatrol\Rules\NoSuperglobals;

it('reports exit and die', function () {
    $results = inspect(NoExit::class, [
        'app/Service.php' => '<?php
if ($failed) {
    die("nope");
}
exit;',
    ]);

    expect($results)->toHaveCount(2);
});

it('allows exit in console commands', function () {
    expect(inspect(NoExit::class, [
        'app/Console/Commands/Sync.php' => '<?php
class Sync extends Command {
    public function handle() {
        exit(self::FAILURE);
    }
}',
    ]))->toBeEmpty();
});

it('reports request superglobals', function () {
    $results = inspect(NoSuperglobals::class, [
        'app/Service.php' => '<?php
$name = $_POST["name"];
$page = $_GET["page"] ?? 1;
$agent = $_SERVER["HTTP_USER_AGENT"];
$get = $request->query("page");',
    ]);

    expect($results)->toHaveCount(2)
        ->and($results[0]->message)->toContain('$_POST')
        ->and($results[1]->message)->toContain('$_GET');
});
