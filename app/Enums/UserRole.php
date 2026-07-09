<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Accountant = 'accountant';
    case Cashier = 'cashier';
    case BudgetOfficer = 'budget_officer';
    case Viewer = 'viewer';

    /**
     * All role values as strings.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role) => $role->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Accountant => 'Accountant',
            self::Cashier => 'Cashier',
            self::BudgetOfficer => 'Budget Officer',
            self::Viewer => 'Viewer',
        };
    }
}
