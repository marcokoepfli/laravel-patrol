# Contributing

Contributions are welcome! Here's how you can help.

## Bug Reports

If you find a bug, please open an issue with:
- A clear description of the problem
- Steps to reproduce
- Expected vs actual behavior

## Adding Rules

New rules are the best way to contribute. Before you start, check that the rule clears the bar:

- It points at something that breaks or is dangerous in production, or
- the Laravel docs explicitly recommend the alternative. Link that section in `docsUrl()`.

Pure matters of taste can still go in, but only into the `strict` preset.

A rule should:

1. Extend `MarcoKoepfli\LaravelPatrol\Rules\AbstractRule`
2. Work on the AST for PHP files (`checkPhp()`), not on regular expressions
3. Give an actionable `suggestion` with every violation
4. Come with tests in `tests/Rules/`, including the cases it must not report
5. Be added to the right preset. New rules go into `strict` first and move to `recommended` with the next major version, so a minor update never breaks someone's build

Please run a new rule against a real application or two before opening the PR. False positives are what makes people turn a linter off.

## Development Setup

```bash
git clone git@github.com:marcokoepfli/laravel-patrol.git
cd laravel-patrol
composer install
```

## Running Tests

```bash
composer test          # Run tests
composer analyse       # Run PHPStan
composer format        # Fix code style
```

## Pull Requests

1. Fork the repo and create a branch from `main`
2. Make your changes
3. Ensure all tests pass: `composer test`
4. Ensure PHPStan passes: `composer analyse`
5. Ensure code style is clean: `vendor/bin/pint`
6. Submit a PR with a clear description
