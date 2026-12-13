# no-raw-sql-interpolation

Severity: `warning` · Preset: `recommended` and up

Reports variables that are interpolated or concatenated into raw SQL: `DB::raw()`, `DB::select()`, `DB::statement()`, `whereRaw()`, `selectRaw()`, `orderByRaw()`, `havingRaw()`, `groupByRaw()` and friends.

## Reported

```php
$users = DB::select("select * from users where email = '$email'");

$query->whereRaw("price > $min");
```

## Better

```php
$users = DB::select('select * from users where email = ?', [$email]);

$query->whereRaw('price > ?', [$min]);
```

## Why

Raw expressions are put into the query as plain strings. A variable inside that string is a SQL injection as soon as its value can be influenced from outside. Bindings do not have that problem.

Laravel docs: https://laravel.com/docs/queries#raw-expressions

## Good to know

Column and table names cannot be bound, so code like `orderByRaw("$column desc")` is reported too. If the value comes from your own code and never from user input, that is fine. Say so with a comment:

```php
$query->orderByRaw("$column desc"); // @patrol-ignore no-raw-sql-interpolation
```

Literals and constants (`'... ' . self::TABLE`) are not reported.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoRawSqlInterpolation::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-raw-sql-interpolation
```
