<?php

namespace App\Support\Filament;

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Request;

final class BarcodeWarehouseFolderNav
{
    public const NAVIGATION_GROUP = 'بارکد انبار';

    public static function isActiveContext(): bool
    {
        $path = '/'.ltrim(Request::path(), '/');

        foreach (self::navigationItems() as $item) {
            $url = $item->getUrl();
            if ($url !== null && self::urlMatches($path, (string) $url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array{label: string, icon: string, url: string, active: bool}>
     */
    public static function folderItems(): array
    {
        return self::navigationItems()
            ->map(fn (NavigationItem $item): array => [
                'label' => (string) $item->getLabel(),
                'icon' => (string) ($item->getIcon() ?? 'heroicon-o-folder'),
                'url' => (string) $item->getUrl(),
                'active' => $item->isActive(),
            ])
            ->values()
            ->all();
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
            ->filter(fn ($item) => $item instanceof NavigationItem)
            ->filter(fn (NavigationItem $item) => trim((string) ($item->getGroup() ?? '')) === self::NAVIGATION_GROUP)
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