# Upgrading

## From 1.x to 2.0

2.0 needs Laravel 12 or 13. Stay on 1.x if you are still on Laravel 11.

### Things you will notice

- **The command fails on warnings.** `--fail-on` now defaults to `warning`. Pass `--fail-on=error` to get the old behaviour, or run `php artisan patrol --generate-baseline` once to accept the current state.
- **`no-raw-queries` is gone.** It reported every `DB::select()` and `DB::raw()`, which is not wrong by itself. `no-raw-sql-interpolation` replaces it and only reports raw SQL that has variables in it.
- **`use-form-requests` got a threshold.** Inline validation is only reported with more than 4 rules. Set `max_inline_rules` to `0` if you want every inline validation reported.
- **`use-resource-controllers` only counts resource actions** (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) and reports from 4 of them.
- **`no-env-outside-config` is an error** and also looks at Blade views.
- **New rules in `recommended`:** `no-debug-statements`, `no-unescaped-request-data`, `no-raw-sql-interpolation`, `no-unvalidated-mass-assignment`, `no-queries-in-blade`, `no-string-route-actions`, `no-superglobals`, `no-exit`.
- **`use-resource-controllers` moved to `strict`.**
- **`no-business-logic-in-controllers` is now `no-fat-controllers`** (`NoFatControllers`). It always just counted statements, the new name says so. Update the class in your config and any `@patrol-ignore` comments that name it.
- A `// @patrol-ignore` at the end of a line no longer silences the line below it.

### Config

Publish the config again or adjust yours:

- Values in `rules` can be an array of options now, not just `true`/`false`.
- New key `baseline`.
- `paths` and `exclude` apply to all rules. Controllers, models and route files are found anywhere inside `paths`, not only in `app/Http/Controllers`, `routes` and `resources/views`.

### Custom rules

The rule contract changed. A rule now receives one file at a time, which keeps memory flat on large projects:

```php
// 1.x
public function check(ProjectContext $context): array
{
    $violations = [];

    foreach ($context->phpFiles() as $file) {
        $code = $file->getContents();
        $ast = $context->analyzer()->parse($code);

        foreach ($context->analyzer()->findFunctionCalls($ast, 'env') as $call) {
            if ($this->shouldIgnore($call, $context->analyzer(), $code)) {
                continue;
            }

            $violations[] = $this->violation(
                message: 'env() called',
                file: $context->relativePath($file->getRealPath()),
                line: $call->getStartLine(),
            );
        }
    }

    return $violations;
}

// 2.0
protected function checkPhp(SourceFile $file, array $ast): array
{
    $violations = [];

    foreach ($this->analyzer()->findFunctionCalls($ast, 'env') as $call) {
        $violations[] = $this->violation('env() called', $file, $call);
    }

    return $violations;
}
```

- `@patrol-ignore` is handled for you, `shouldIgnore()` and `hasIgnoreComment()` are gone.
- The severity is a property on the rule (`protected Severity $severity = Severity::Info;`), not an argument of `violation()`.
- `findMethodCalls($ast, 'validate')` matches the method on any receiver. The variable name argument is gone.
- `ProjectContext::filesIn()` and `read()` are gone. Use `files()`, `phpFiles()`, `bladeFiles()` or `file($relativePath)`.
- If you implement the `Rule` interface directly instead of extending `AbstractRule`, add `severity()`, `configure()` and `finish()`.
