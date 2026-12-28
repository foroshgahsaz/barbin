<?php

namespace App\Support\Filament;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request;

final class OutlookShell
{
    public const DASHBOARD_KEY = '__dashboard__';

    /** ترتیب ماژول‌های ریل (سرمنو) */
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
     * @return array<int, array{key: string, label: string, icon: string, first_url: ?string}>
     */
    public static function railModules(): array
    {
        $items = self::navigationItems();

        $modules = [];

        foreach (self::MODULE_ORDER as $group) {
            $groupItems = self::itemsInGroup($items, $group);
            if ($groupItems->isEmpty()) {
                continue;
            }

            $modules[] = [
                'key' => $group,
                'label' => $group,
                'icon' => self::iconForModule($group),
                'first_url' => $groupItems->first()?->getUrl(),
            ];
        }

        return $modules;
    }

    /**
     * @return array<int, array{key: string, label: string, icon: string, url: string, active: bool}>
     */
    public static function folderItems(?string $moduleKey = null): array
    {
        $moduleKey ??= self::activeModuleKey();
        $items = self::navigationItems();

        if ($moduleKey === self::DASHBOARD_KEY) {
            $rows = [
                self::mapFolderRowManual('داشبورد', Dashboard::getUrl(), true, 'heroicon-o-squares-2x2'),
            ];

            foreach (self::MODULE_ORDER as $group) {
                $first = self::itemsInGroup($items, $group)->first();
                if ($first === null) {
                    continue;
                }

                $rows[] = self::mapFolderRowManual(
                    $group,
                    (string) $first->getUrl(),
                    false,
                    self::iconForModule($group),
                );
            }

            return $rows;
        }

        return self::itemsInGroup($items, $moduleKey)
            ->map(fn (NavigationItem $item) => self::mapFolderRow($item))
            ->values()
            ->all();
    }

    public static function activeModuleKey(): string
    {
        if (Request::routeIs('filament.admin.pages.dashboard')) {
            return self::DASHBOARD_KEY;
        }

        $path = '/'.ltrim(Request::path(), '/');
        $items = self::navigationItems();

        foreach ($items as $item) {
            $url = $item->getUrl();
            if ($url !== null && self::urlMatches($path, $url)) {
                $group = trim((string) ($item->getGroup() ?? ''));

                return $group !== '' ? $group : self::DASHBOARD_KEY;
            }
        }

        foreach (self::MODULE_ORDER as $group) {
            if (self::itemsInGroup($items, $group)->isNotEmpty()) {
                return $group;
            }
        }

        return self::DASHBOARD_KEY;
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public static function ribbonQuickActions(?string $moduleKey = null): array
    {
        $moduleKey ??= self::activeModuleKey();

        if ($moduleKey === self::DASHBOARD_KEY) {
            return [];
        }

        $presets = match ($moduleKey) {
            'بارکد انبار' => [
                'انبارها',
                'حواله ورود',
                'حواله خروج',
                'اسکن کارتن / تایم‌لاین',
                'مقاصد خروج',
            ],
            'فروش' => [
                'فایل‌های فروش',
                'محصولات',
                'مشتریان',
            ],
            'انبار' => [
                'بارگذاری موجودی',
                'تاریخچه موجودی',
                'تحلیل انبار',
            ],
            'گزارش‌ها' => [
                'گزارش مدیریتی',
            ],
            'تنظیمات' => [
                'تنظیمات SMS.ir',
                'پیام‌رسان‌ها',
                'کاربران',
            ],
            default => [],
        };

        if ($presets === []) {
            return [];
        }

        $byLabel = self::itemsInGroup(self::navigationItems(), $moduleKey === self::DASHBOARD_KEY ? null : $moduleKey)
            ->keyBy(fn (NavigationItem $item) => $item->getLabel());

        $out = [];
        foreach ($presets as $label) {
            /** @var NavigationItem|null $nav */
            $nav = $byLabel->get($label);
            if ($nav?->getUrl()) {
                $out[] = ['label' => $label, 'url' => $nav->getUrl()];
            }
        }

        return $out;
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    public static function menuTabs(): array
    {
        return [
            ['label' => 'داشبورد', 'url' => Dashboard::getUrl(), 'active' => Request::routeIs('filament.admin.pages.dashboard')],
            ['label' => 'مشاهده', 'url' => '#', 'active' => false],
            ['label' => 'راهنمایی', 'url' => '#', 'active' => false],
            ['label' => 'فایل', 'url' => '#', 'active' => false],
        ];
    }

    public static function moduleAccountHeading(?string $moduleKey = null): string
    {
        $moduleKey ??= self::activeModuleKey();

        if ($moduleKey === self::DASHBOARD_KEY) {
            return 'داشبورد';
        }

        return $moduleKey;
    }

    public static function iconForModule(string $module): string
    {
        return self::MODULE_ICONS[$module] ?? 'heroicon-o-folder';
    }

    /**
     * @return Collection<int, NavigationItem>
     */
    private static function navigationItems(): Collection
    {
        $panel = Filament::getCurrentPanel();
        if ($panel === null) {
            return collect();
        }

        return collect($panel->getNavigation())
            ->filter(fn ($item) => $item instanceof NavigationItem);
    }

    /**
     * @param  Collection<int, NavigationItem>  $items
     * @return Collection<int, NavigationItem>
     */
    private static function itemsInGroup(Collection $items, ?string $group): Collection
    {
        return $items
            ->filter(function (NavigationItem $item) use ($group): bool {
                $itemGroup = trim((string) ($item->getGroup() ?? ''));

                if ($group === null || $group === self::DASHBOARD_KEY) {
                    return $itemGroup === '';
                }

                return $itemGroup === $group;
            })
            ->sortBy(fn (NavigationItem $item) => $item->getSort() ?? 999)
            ->values();
    }

    /**
     * @return array{key: string, label: string, icon: string, url: string, active: bool}
     */
    private static function mapFolderRow(NavigationItem $item): array
    {
        return self::mapFolderRowManual(
            (string) $item->getLabel(),
            (string) $item->getUrl(),
            $item->isActive(),
            (string) ($item->getIcon() ?? 'heroicon-o-folder'),
        );
    }

    /**
     * @return array{key: string, label: string, icon: string, url: string, active: bool}
     */
    private static function mapFolderRowManual(string $label, string $url, bool $active, string $icon): array
    {
        return [
            'key' => md5($label.$url),
            'label' => $label,
            'icon' => $icon,
            'url' => $url,
            'active' => $active,
        ];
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