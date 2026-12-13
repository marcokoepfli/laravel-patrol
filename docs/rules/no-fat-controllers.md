# no-fat-controllers

Severity: `warning` · Preset: `strict`

Reports public controller methods with more than 10 statements. Nested statements count too.

## Reported

```php
public function store(Request $request)
{
    $order = new Order;
    $order->user_id = $request->user()->id;
    // ... 15 more lines of totals, stock checks and mails
}
```

## Better

```php
public function store(StoreOrderRequest $request, PlaceOrder $placeOrder)
{
    $order = $placeOrder->handle($request->user(), $request->validated());

    return to_route('orders.show', $order);
}
```

## Why

This is a rule of thumb, not a law, which is why it lives in `strict`. A long action usually means that logic which should be reusable from a job or a command is stuck in the HTTP layer.

Laravel docs: https://laravel.com/docs/controllers

## Good to know

`__construct()` and `middleware()` are skipped. A class counts as a controller when its name ends in `Controller` or it extends one.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoFatControllers::class => ['max_statements' => 10],
],
```

| Option | Default | |
|--------|---------|---|
| `max_statements` | `10` | Allowed statements per method. |
| `severity` | `warning` | `error`, `warning` or `info` |

Silence a single finding with a comment on the same line or the line above:

```php
// @patrol-ignore no-fat-controllers
```
