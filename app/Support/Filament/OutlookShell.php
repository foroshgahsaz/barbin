<?php

namespace App\Support\Filament;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use App\Filament\Pages\BarbinDashboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request;

final class OutlookShell
{
    public const DASHBOARD_KEY = '__dashboard__';

    /** @var list<string> */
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
     * @return list<array{key: string, label: string, icon: string, url: string}>
     */
    public static function railModules(): array
    {
        $modules = [[
            'key' => self::DASHBOARD_KEY,
            'label' => 'داشبورد',
            'icon' => 'heroicon-o-home',
            'url' => BarbinDashboard::getUrl(),
        ]];

        foreach (self::MODULE_ORDER as $group) {
            $items = self::itemsInGroup($group);
            $url = $items->first()['url'] ?? null;

            if ($url === null) {
                continue;
            }

            $modules[] = [
                'key' => $group,
                'label' => $group,
                'icon' => self::iconForModule($group),
                'url' => $url,
            ];
        }

        return $modules;
    }

    /**
     * @return list<array{key: string, label: string, icon: string, url: string, active: bool}>
     */
    public static function folderItems(?string $moduleKey = null): array
    {
        $moduleKey ??= self::activeModuleKey();

        if ($moduleKey === self::DASHBOARD_KEY) {
            $rows = [[
                'key' => self::DASHBOARD_KEY,
                'label' => 'داشبورد',
                'icon' => 'heroicon-o-home',
                'url' => BarbinDashboard::getUrl(),
                'active' => Request::routeIs('filament.admin.pages.barbin-dashboard'),
            ]];

            foreach (self::railModules() as $module) {
                if ($module['key'] === self::DASHBOARD_KEY) {
                    continue;
                }

                $rows[] = [
                    'key' => $module['key'],
                    'label' => $module['label'],
                    'icon' => $module['icon'],
                    'url' => $module['url'],
                    'active' => false,
                ];
            }

            return $rows;
        }

        return self::itemsInGroup($moduleKey)->all();
    }

    public static function activeModuleKey(): string
    {
        if (Request::routeIs('filament.admin.pages.barbin-dashboard')) {
            return self::DASHBOARD_KEY;
        }

        $path = '/'.ltrim(Request::path(), '/');
        $bestGroup = null;
        $bestLength = -1;

        foreach (self::allItems() as $item) {
            if (! self::urlMatches($path, $item['url'])) {
                continue;
            }

            $length = strlen((string) (parse_url($item['url'], PHP_URL_PATH) ?? ''));
            if ($length <= $bestLength) {
                continue;
            }

            $bestLength = $length;
            $bestGroup = $item['group'] !== '' ? $item['group'] : self::DASHBOARD_KEY;
        }

        if (is_string($bestGroup)) {
            return $bestGroup;
        }

        return self::DASHBOARD_KEY;
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    public static function ribbonQuickActions(?string $moduleKey = null): array
    {
        $moduleKey ??= self::activeModuleKey();

        $presets = match ($moduleKey) {
            self::DASHBOARD_KEY => ['فروش', 'انبار', 'بارکد انبار', 'گزارش‌ها', 'تنظیمات'],
            'بارکد انبار' => ['انبارها', 'موجودی انبار', 'حواله ورود', 'حواله خروج', 'اسکن کارتن / تایم‌لاین'],
            'فروش' => ['فایل‌های فروش', 'محصولات', 'مشتریان', 'تاریخچه ارسال'],
            'انبار' => ['بارگذاری موجودی', 'تاریخچه موجودی', 'تحلیل انبار'],
            'گزارش‌ها' => ['گزارش مدیریتی'],
            'تنظیمات' => ['کاربران', 'نقش‌ها', 'تنظیمات SMS.ir', 'برندینگ و PDF'],
            default => [],
        };

        if ($moduleKey === self::DASHBOARD_KEY) {
            $byLabel = collect(self::railModules())->keyBy('label');
        } else {
            $byLabel = self::itemsInGroup($moduleKey)->keyBy('label');
        }

        $actions = [];
        foreach ($presets as $label) {
            $item = $byLabel->get($label);
            if (! is_array($item) || empty($item['url'])) {
                continue;
            }

            $actions[] = ['label' => $label, 'url' => $item['url']];
        }

        return $actions;
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function menuTabs(): array
    {
        $moduleKey = self::activeModuleKey();

        return array_map(
            fn (array $module): array => [
                'label' => $module['label'],
                'url' => $module['url'],
                'active' => $module['key'] === $moduleKey,
            ],
            self::railModules(),
        );
    }

    /**
     * @return array{label: string, url: string}|null
     */
    public static function primaryCreateAction(): ?array
    {
        $panel = Filament::getCurrentPanel() ?? Filament::getPanel('admin');
        if ($panel === null) {
            return null;
        }

        foreach ($panel->getResources() as $resource) {
            if (! is_string($resource) || ! is_subclass_of($resource, \Filament\Resources\Resource::class)) {
                continue;
            }

            if (! request()->routeIs($resource::getRouteBaseName().'.index')) {
                continue;
            }

            if (! $resource::hasPage('create') || ! $resource::canCreate()) {
                return null;
            }

            return [
                'label' => 'ایجاد '.$resource::getModelLabel(),
                'url' => $resource::getUrl('create'),
            ];
        }

        return null;
    }

    public static function moduleHeading(?string $moduleKey = null): string
    {
        $moduleKey ??= self::activeModuleKey();

        return $moduleKey === self::DASHBOARD_KEY ? 'انبار بین' : $moduleKey;
    }

    public static function iconForModule(string $module): string
    {
        return self::MODULE_ICONS[$module] ?? 'heroicon-o-folder';
    }

    /**
     * @return Collection<int, array{key: string, label: string, icon: string, url: string, active: bool, group: string}>
     */
    private static function allItems(): Collection
    {
        $items = collect();

        foreach (self::navigationGroups() as $group) {
            $groupLabel = trim((string) ($group->getLabel() ?? ''));

            foreach (self::flattenItems($group->getItems()) as $item) {
                $url = $item->getUrl();
                if (! is_string($url) || $url === '') {
                    continue;
                }

                $icon = $item->getIcon();

                $items->push([
                    'key' => md5($url),
                    'label' => $item->getLabel(),
                    'icon' => is_string($icon) && $icon !== '' ? $icon : 'heroicon-o-folder',
                    'url' => $url,
                    'active' => $item->isActive(),
                    'group' => $groupLabel,
                ]);
            }
        }

        return $items;
    }

    /**
     * @return Collection<int, array{key: string, label: string, icon: string, url: string, active: bool}>
     */
    private static function itemsInGroup(string $group): Collection
    {
        return self::allItems()
            ->filter(fn (array $item): bool => $item['group'] === $group)
            ->map(fn (array $item): array => [
                'key' => $item['key'],
                'label' => $item['label'],
                'icon' => $item['icon'],
                'url' => $item['url'],
                'active' => $item['active'],
            ])
            ->values();
    }

    /**
     * @return list<NavigationGroup>
     */
    private static function navigationGroups(): array
    {
        $panel = Filament::getCurrentPanel() ?? Filament::getPanel('admin');

        if ($panel === null) {
            return [];
        }

        Filament::setCurrentPanel($panel);

        return $panel->getNavigation();
    }

    /**
     * @param  iterable<mixed>  $items
     * @return list<NavigationItem>
     */
    private static function flattenItems(iterable $items): array
    {
        $flat = [];

        foreach ($items as $item) {
            if (! $item instanceof NavigationItem) {
                continue;
            }

            $flat[] = $item;

            foreach (self::flattenItems($item->getChildItems()) as $child) {
                $flat[] = $child;
            }
        }

        return $flat;
    }

    private static function urlMatches(string $currentPath, string $itemUrl): bool
    {
        $itemPath = parse_url($itemUrl, PHP_URL_PATH) ?? '';
        $itemPath = '/'.ltrim($itemPath, '/');

        if ($itemPath === '/' || $itemPath === '/admin') {
            return $currentPath === $itemPath || $currentPath === '/admin';
        }

        if ($currentPath === $itemPath) {
            return true;
        }

        return str_starts_with($currentPath, rtrim($itemPath, '/').'/');
    }
}
