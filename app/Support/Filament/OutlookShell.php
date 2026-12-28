<?php

namespace App\Support\Filament;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;

final class OutlookShell
{
    public const HOME_KEY = '__home__';

    /** @var array<string, string> */
    private const GROUP_ICONS = [
        'فروش' => 'heroicon-o-shopping-bag',
        'انبار' => 'heroicon-o-building-storefront',
        'بارکد انبار' => 'heroicon-o-qr-code',
        'گزارش‌ها' => 'heroicon-o-presentation-chart-line',
        'تنظیمات' => 'heroicon-o-cog-6-tooth',
    ];

    /**
     * @return array<int, array{key: string, label: string, icon: string}>
     */
    public static function railEntries(): array
    {
        $panel = Filament::getCurrentPanel();
        if ($panel === null) {
            return [];
        }

        $entries = [
            [
                'key' => self::HOME_KEY,
                'label' => 'اصلی',
                'icon' => 'heroicon-o-home',
            ],
        ];

        $seen = [];
        foreach ($panel->getNavigation() as $item) {
            if (! $item instanceof NavigationItem) {
                continue;
            }

            $group = trim((string) ($item->getGroup() ?? ''));
            if ($group === '' || isset($seen[$group])) {
                continue;
            }

            $seen[$group] = true;
            $entries[] = [
                'key' => $group,
                'label' => $group,
                'icon' => self::iconForGroup($group),
            ];
        }

        return $entries;
    }

    public static function iconForGroup(string $group): string
    {
        return self::GROUP_ICONS[$group] ?? 'heroicon-o-folder';
    }
}