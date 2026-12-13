<?php

use MarcoKoepfli\LaravelPatrol\Rules\NoBusinessLogicInControllers;
use MarcoKoepfli\LaravelPatrol\Rules\NoUnvalidatedMassAssignment;
use MarcoKoepfli\LaravelPatrol\Rules\UseFormRequests;

function controller(string $body, string $class = 'UserController extends Controller'): string
{
    return "<?php\nnamespace App\\Http\\Controllers;\n\nclass {$class}\n{\n{$body}\n}";
}

it('reports inline validation with many rules', function (string $call) {
    $results = inspect(UseFormRequests::class, [
        'app/Http/Controllers/UserController.php' => controller("
    public function store(Request \$request)
    {
        {$call};
    }"),
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->message)->toBe('Inline validation with 5 rules (max: 4)');
})->with([
    '$request->validate(["a" => "required", "b" => "required", "c" => "required", "d" => "required", "e" => "required"])',
    'request()->validate(["a" => "required", "b" => "required", "c" => "required", "d" => "required", "e" => "required"])',
    '$this->validate($request, ["a" => "required", "b" => "required", "c" => "required", "d" => "required", "e" => "required"])',
    'Validator::make($request->all(), ["a" => "required", "b" => "required", "c" => "required", "d" => "required", "e" => "required"])',
]);

it('allows small inline validation', function () {
    expect(inspect(UseFormRequests::class, [
        'app/Http/Controllers/UserController.php' => controller('
    public function store(Request $request)
    {
        $request->validate(["name" => "required", "email" => "required|email"]);
        $this->importer->validate($file);
    }'),
    ]))->toBeEmpty();
});

it('respects the max_inline_rules option', function () {
    $files = [
        'app/Http/Controllers/UserController.php' => controller('
    public function store(Request $request)
    {
        $request->validate(["name" => "required", "email" => "required|email"]);
    }'),
    ];

    expect(inspect(UseFormRequests::class, $files, ['max_inline_rules' => 1]))->toHaveCount(1);
});

it('only looks at controllers, wherever they live', function () {
    $body = '
    public function store(Request $request)
    {
        $request->validate(["a" => "required", "b" => "required", "c" => "required", "d" => "required", "e" => "required"]);
    }';

    $results = inspect(UseFormRequests::class, [
        'app/Domain/Billing/InvoiceController.php' => controller($body, 'InvoiceController'),
        'app/Livewire/CreateUser.php' => controller($body, 'CreateUser extends Component'),
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->file)->toBe('app/Domain/Billing/InvoiceController.php');
});

it('reports controller methods with too many statements', function () {
    $statements = str_repeat("        \$total += 1;\n", 11);

    $results = inspect(NoBusinessLogicInControllers::class, [
        'app/Http/Controllers/UserController.php' => controller("
    public function __construct()
    {
{$statements}    }

    public function store()
    {
{$statements}    }

    public function show()
    {
        return view('users.show');
    }

    private function helper()
    {
{$statements}    }"),
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->message)->toBe('Method store() has 11 statements (max: 10)');
});

it('counts nested statements', function () {
    $results = inspect(NoBusinessLogicInControllers::class, [
        'app/Http/Controllers/UserController.php' => controller('
    public function store()
    {
        if ($a) {
            foreach ($items as $item) {
                $item->save();
            }
        } else {
            return 1;
        }

        return 2;
    }'),
    ], ['max_statements' => 4]);

    expect($results)->toHaveCount(1)
        ->and($results[0]->message)->toContain('has 5 statements');
});

it('reports all request input passed to mass assignment', function (string $call) {
    expect(inspect(NoUnvalidatedMassAssignment::class, [
        'app/Http/Controllers/UserController.php' => controller("
    public function store(Request \$request, User \$user)
    {
        {$call};
    }"),
    ]))->toHaveCount(1);
})->with([
    'User::create($request->all())',
    '$user->update($request->all())',
    '$user->fill(request()->all())->save()',
    '$user->posts()->create($request->input())',
    'User::updateOrCreate(["email" => $email], Request::all())',
]);

it('allows validated input', function (string $call) {
    expect(inspect(NoUnvalidatedMassAssignment::class, [
        'app/Http/Controllers/UserController.php' => controller("
    public function store(StoreUserRequest \$request, User \$user)
    {
        {$call};
    }"),
    ]))->toBeEmpty();
})->with([
    'User::create($request->validated())',
    '$user->update($request->safe()->only(["name"]))',
    '$user->update($request->only("name"))',
    '$user->update(["name" => $request->input("name")])',
    'User::all()',
    'HttpRequest::create($uri, "POST", $request->all())',
    '$this->repo->update($user, $request->all())',
]);
