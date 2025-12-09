<?php

namespace App\Enums;

enum PassengerType: string
{
    case ADULT = 'adult';
    case CHILD = 'child';
    case INFANT = 'infant';

    public function label(): string
    {
        return match($this) {
            self::ADULT => 'Adult',
            self::CHILD => 'Child',
            self::INFANT => 'Infant',
        };
    }

    public function minAge(): int
    {
        return match($this) {
            self::ADULT => 12,
            self::CHILD => 2,
            self::INFANT => 0,
        };
    }

    public function maxAge(): ?int
    {
        return match($this) {
            self::ADULT => null,
            self::CHILD => 11,
            self::INFANT => 1,
        };
    }

    public function requiresId(): bool
    {
        return $this === self::ADULT;
    }

    public static function fromAge(int $age): self
    {
        return match(true) {
            $age >= 12 => self::ADULT,
            $age >= 2 => self::CHILD,
            default => self::INFANT,
        };
    }
}
