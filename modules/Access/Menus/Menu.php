<?php

namespace Modules\Access\Menus;

use Filament\Support\Icons\Heroicon;

/**
 * The single list of admin menus. Roles store the values, policies check them.
 */
enum Menu: string
{
    case Dashboard = 'dashboard';
    case Businesses = 'businesses';
    case Research = 'research';
    case Solutions = 'solutions';
    case Users = 'users';
    case Roles = 'roles';
    case Services = 'services';
    case Components = 'components';
    case MinimumPrices = 'minimum_prices';
    case Demos = 'demos';
    case Proposals = 'proposals';
    case AuditLog = 'audit_log';

    public function label(): string
    {
        return match ($this) {
            self::Dashboard => 'Dashboard',
            self::Businesses => 'Businesses',
            self::Research => 'Research',
            self::Solutions => 'Solutions',
            self::Users => 'Users',
            self::Roles => 'Roles',
            self::Services => 'Services',
            self::Components => 'Components',
            self::MinimumPrices => 'Minimum prices',
            self::Demos => 'Demos',
            self::Proposals => 'Proposals',
            self::AuditLog => 'Audit log',
        };
    }

    public function icon(): Heroicon
    {
        return match ($this) {
            self::Dashboard => Heroicon::OutlinedHome,
            self::Businesses => Heroicon::OutlinedBuildingOffice2,
            self::Research => Heroicon::OutlinedLightBulb,
            self::Solutions => Heroicon::OutlinedRectangleStack,
            self::Users => Heroicon::OutlinedUsers,
            self::Roles => Heroicon::OutlinedShieldCheck,
            self::Services => Heroicon::OutlinedBriefcase,
            self::Components => Heroicon::OutlinedPuzzlePiece,
            self::MinimumPrices => Heroicon::OutlinedCurrencyRupee,
            self::Demos => Heroicon::OutlinedComputerDesktop,
            self::Proposals => Heroicon::OutlinedDocumentText,
            self::AuditLog => Heroicon::OutlinedClipboardDocumentList,
        };
    }

    public function sort(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * Known menu values from the given list, without repeats, in menu order.
     *
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    public static function clean(array $values): array
    {
        $known = array_map(fn (self $menu): string => $menu->value, self::cases());

        return array_values(array_filter($known, fn (string $value): bool => in_array($value, $values, true)));
    }
}
