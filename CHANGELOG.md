# Changelog

All notable changes to `laravel-patrol` will be documented in this file.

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
