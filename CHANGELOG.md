# Changelog

All notable changes to `laravel-patrol` will be documented in this file.

## v2.0.0 - 2026-12-13

Patrol 2 is mostly about trust: fewer false positives, rules that point at real problems, and a way to add it to an existing project without fixing everything on day one.

Requires Laravel 12 or 13. Upgrading from 1.x? Read [UPGRADING.md](https://github.com/marcokoepfli/laravel-patrol/blob/main/UPGRADING.md) first.

### Added

- 10 new rules: `no-debug-statements`, `no-unescaped-request-data`, `no-raw-sql-interpolation`, `no-unvalidated-mass-assignment`, `no-queries-in-blade`, `no-string-route-actions`, `no-superglobals`, `no-exit`, `no-unguarded-models`, `prevent-lazy-loading`, plus `use-attribute-accessors`
- Baseline: `php artisan patrol --generate-baseline` accepts the current state, only new violations are reported afterwards
- `--dirty` and path arguments to check only what you touched
- `--format=github` for annotations on pull requests
- `@patrol-ignore rule-id` to silence a single rule
- Rule options and severity overrides in the config
- `php artisan patrol:rules` and `php artisan make:patrol-rule`
- A guideline for Laravel Boost, so AI agents run Patrol after changing code
- `--rule` can be passed several times

### Changed

- `--fail-on` defaults to `warning`
- `no-env-outside-config` is an error and also checks Blade views
- `use-form-requests` only reports inline validation with more than 4 rules
- `use-resource-controllers` only counts real resource actions and moved to `strict`
- `no-business-logic-in-controllers` is now called `no-fat-controllers`
- Controllers, models and route files are found by class, not by folder. `paths` and `exclude` apply to every rule
- Files are checked one at a time, memory stays flat on large apps (about 20 MB instead of 450 MB on a 2600 file project)
- Files with syntax errors and rules that throw are reported instead of being skipped silently or aborting the run
- Custom rules implement `checkPhp()` / `checkBlade()` instead of `check(ProjectContext)`

### Removed

- `no-raw-queries`, replaced by `no-raw-sql-interpolation`
- Laravel 11 support

## v1.1.1 - 2026-12-13

### Fixed

- Allow `symfony/finder` 8. A fresh Laravel 13 app ships with Symfony 8, so `composer require` failed on v1.1.0

## v1.1.0 - 2026-12-13

### Added

- Laravel 13 support
- The Laravel version is detected automatically. Set `'version' => null` in `config/patrol.php` (the new default), a fixed number still works
- `--fail-on=warning|info` to make the command fail in CI. Default stays `error`, so nothing changes for existing setups

### Fixed

- `--rule` now limits which rules run. Before, it only hid lines in the text output, so the counts, the summary and `--format=json` were wrong
- Unknown rule IDs exit with code 2 instead of reporting "no violations"
- The banner shows the installed version instead of a hardcoded `v1.0`
- `env()` calls in `config/` were reported on Windows because of backslash paths
- `exclude` was ignored when none of the configured `paths` existed

### Changed

- Tests run on Laravel 12 and 13, PHP 8.3 to 8.5, Linux and Windows. Laravel 11 is end of life, it can still be installed but is no longer tested

## v1.0.1 - 2026-03-15

- Add terminal-style logo and ASCII banner with red gradient

## v1.0.0 - 2026-03-15

Initial release

- 6 built-in rules with AST parsing (nikic/php-parser)
- Presets: strict, recommended, relaxed
- Laravel 11 & 12 support
- PHP 8.3+ required
- Custom rules support
- @patrol-ignore suppression
- JSON output for CI pipelines
- Version-aware Laravel docs links
