# no-unescaped-request-data

Severity: `error` · Preset: `relaxed` and up

Reports `{!! !!}` in Blade when the expression contains request data: `request()`, `$request`, `old()`, `Request::` or a superglobal.

## Reported

```blade
<h1>Results for {!! request('q') !!}</h1>

<textarea>{!! old('body') !!}</textarea>
```

## Better

```blade
<h1>Results for {{ request('q') }}</h1>

<textarea>{{ old('body') }}</textarea>
```

## Why

`{!! !!}` prints the value as is. If it comes straight from the request, anyone can put a `<script>` tag into a link and have it run in your visitor's browser. `{{ }}` escapes the value and costs nothing.

Laravel docs: https://laravel.com/docs/blade#displaying-unescaped-data

## Good to know

Other unescaped output, like `{!! $post->html !!}`, is not reported. Patrol cannot know where that value comes from.

## Configuration

```php
// config/patrol.php
'rules' => [
    \MarcoKoepfli\LaravelPatrol\Rules\NoUnescapedRequestData::class => false, // or true to turn it on
],
```

The only option is `severity` (`error`, `warning`, `info`).

Silence a single finding with a comment on the same line or the line above:

```blade
{{-- @patrol-ignore no-unescaped-request-data --}}
```
