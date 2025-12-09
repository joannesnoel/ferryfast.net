<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case OWNER = 'owner';
    case MANAGER = 'manager';
    case AGENT = 'agent';
    case ACCOUNTANT = 'accountant';
    case PASSENGER = 'passenger';

    public function label(): string
    {
        return match($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::OWNER => 'Owner',
            self::MANAGER => 'Manager',
            self::AGENT => 'Agent',
            self::ACCOUNTANT => 'Accountant',
            self::PASSENGER => 'Passenger',
        };
    }

    public function isTenantRole(): bool
    {
        return in_array($this, [
            self::OWNER,
            self::MANAGER,
            self::AGENT,
            self::ACCOUNTANT,
        ]);
    }

    public function isOperatorRole(): bool
    {
        return in_array($this, [
            self::OWNER,
            self::MANAGER,
            self::AGENT,
            self::ACCOUNTANT,
        ]);
    }
}
