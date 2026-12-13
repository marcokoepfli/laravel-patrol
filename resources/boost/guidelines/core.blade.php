## Laravel Patrol

This project uses Laravel Patrol to check that code follows Laravel conventions.

- After changing PHP or Blade files, run `php artisan patrol --dirty --format=json` and fix every reported violation. Each result has a `suggestion` and a `docs_url`.
- Do not silence a violation with `@patrol-ignore` unless the user asks for it. Never edit `patrol-baseline.json` by hand.
- `php artisan patrol:rules` lists the active rules.
