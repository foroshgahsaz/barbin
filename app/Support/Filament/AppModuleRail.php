<?php

namespace App\Support\Filament;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request;

final class AppModuleRail
{
    /** @var array<int, string> */
    public const MODULE_ORDER = [
        'فروش',
        'انبار',
        'بارکد انبار',
        'گزارش‌ها',
        'تنظیمات',
    ];

    /** @var array<string, string> */
    private const MODULE_ICONS = [
        'فروش' => 'heroicon-o-shopping-bag',
        'انبار' => 'heroicon-o-building-storefront',
        'بارکد انبار' => 'heroicon-o-qr-code',
        'گزارش‌ها' => 'heroicon-o-presentation-chart-line',
        'تنظیمات' => 'heroicon-o-cog-6-tooth',
    ];

    /**
     * @return array<int, array{key: string, label: string, icon: string, url: string}>
     */
    public static function railModules(): array
    {
        $modules = [];

        foreach (self::MODULE_ORDER as $group) {
            $first = self::itemsInGroup($group)->first();
            if ($first === null) {
                continue;
            }

            $modules[] = [
                'key' => $group,
                'label' => $group,
                'icon' => self::iconFor($group),
                'url' => (string) $first->getUrl(),
            ];
        }

        return $modules;
    }

    public static function activeModuleKey(): ?string
    {
        if (Request::routeIs('filament.admin.pages.dashboard')) {
            return null;
        }

        $path = '/'.ltrim(Request::path(), '/');

        foreach (self::MODULE_ORDER as $group) {
            foreach (self::itemsInGroup($group) as $item) {
                $url = $item->getUrl();
                if ($url !== null && self::urlMatches($path, (string) $url)) {
                    return $group;
                }
            }
        }

        return null;
    }

    public static function iconFor(string $group): string
    {
        return self::MODULE_ICONS[$group] ?? 'heroicon-o-folder';
    }

    /**
     * @return Collection<int, NavigationItem>
     */
    private static function itemsInGroup(string $group): Collection
    {
        $panel = Filament::getCurrentPanel();
        if ($panel === null) {
            return collect();
        }

        return collect($panel->getNavigation())
            ->filter(fn ($item) => $item instanceof NavigationItem)
            ->filter(fn (NavigationItem $item) => trim((string) ($item->getGroup() ?? '')) === $group)
            ->sortBy(fn (NavigationItem $item) => $item->getSort() ?? 999)
            ->values();
    }

    private static function urlMatches(string $currentPath, string $itemUrl): bool
    {
        $itemPath = parse_url($itemUrl, PHP_URL_PATH) ?? '';
        $itemPath = '/'.ltrim($itemPath, '/');

        if ($currentPath === $itemPath) {
            return true;
        }

        return str_starts_with($currentPath, rtrim($itemPath, '/').'/');
    }
}