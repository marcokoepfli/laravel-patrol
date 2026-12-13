<?php

namespace MarcoKoepfli\LaravelPatrol\Enums;

enum LaravelVersion: int
{
    case V12 = 12;
    case V13 = 13;

    public static function latest(): self
    {
        return self::V13;
    }

    public static function fromFramework(string $version): self
    {
        $major = (int) $version;

        if ($major < self::V12->value) {
            return self::V12;
        }

        return self::tryFrom($major) ?? self::latest();
    }

    public function docsUrl(string $path): string
    {
        return "https://laravel.com/docs/{$this->value}.x/{$path}";
    }
}
