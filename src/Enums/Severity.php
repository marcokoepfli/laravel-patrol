<?php

namespace MarcoKoepfli\LaravelPatrol\Enums;

enum Severity: string
{
    case Error = 'error';
    case Warning = 'warning';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Error => 'ERROR',
            self::Warning => 'WARNING',
            self::Info => 'INFO',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Error => 'red',
            self::Warning => 'yellow',
            self::Info => 'blue',
        };
    }

    public function isAtLeast(self $other): bool
    {
        return $this->weight() >= $other->weight();
    }

    private function weight(): int
    {
        return match ($this) {
            self::Error => 3,
            self::Warning => 2,
            self::Info => 1,
        };
    }
}
