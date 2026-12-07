<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class StorageDiagnostics
{
    /**
     * @return array<string, mixed>
     */
    public static function run(): array
    {
        $shellUser = self::shellUser();
        $phpUser = self::webPhpUser();

        $disks = [
            'barbin' => (string) config('filesystems.disks.barbin.root'),
            'local' => (string) config('filesystems.disks.local.root'),
            'public' => (string) config('filesystems.disks.public.root'),
        ];

        $paths = [];
        foreach ($disks as $name => $root) {
            $paths[$name] = self::inspectPath($root, $name);
        }

        $probeResults = [];
        foreach (['barbin', 'local', 'public'] as $diskName) {
            $probeResults[$diskName] = self::writeProbe($diskName, 'sales-exports/.barbin-write-probe');
        }

        $publicLink = public_path('storage');
        $publicRoot = (string) config('filesystems.disks.public.root');
        $linkTarget = is_link($publicLink) ? readlink($publicLink) : null;

        return [
            'shell_user' => $shellUser,
            'php_user' => $phpUser,
            'barbin_files_disk' => BarbinStorage::diskName(),
            'disks' => $paths,
            'write_probes' => $probeResults,
            'public_storage_link' => [
                'link_path' => $publicLink,
                'exists' => file_exists($publicLink),
                'is_link' => is_link($publicLink),
                'target' => $linkTarget,
                'expected' => $publicRoot,
            ],
            'fix_as_root' => self::fixCommands($disks, $phpUser, $shellUser),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function inspectMediaRelativePath(string $relativePath): array
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $absolute = MediaPath::absolute($relativePath);
        $viaSymlink = public_path('storage/'.$relativePath);

        $stat = null;
        $owner = null;
        $perms = null;
        $isReadablePhp = false;

        if ($absolute !== null && (is_file($absolute) || is_dir($absolute))) {
            $isReadablePhp = is_readable($absolute);
            $perms = substr(sprintf('%o', @fileperms($absolute)), -4);
            if (function_exists('posix_getpwuid')) {
                $raw = @stat($absolute);
                if ($raw !== false) {
                    $stat = $raw;
                    $pw = posix_getpwuid($raw['uid']);
                    $owner = $pw['name'] ?? (string) $raw['uid'];
                }
            }
        }

        $webUser = self::webPhpUser();
        $webReadable = self::pathReadableAsUser($absolute, $webUser);

        return [
            'relative' => $relativePath,
            'absolute' => $absolute,
            'exists' => $absolute !== null && is_file($absolute),
            'php_readable' => $isReadablePhp,
            'web_user' => $webUser,
            'web_readable' => $webReadable,
            'owner' => $owner,
            'perms' => $perms,
            'browser_url' => MediaPath::browserUrl($relativePath),
            'public_url' => MediaPath::publicUrl($relativePath),
            'symlink_file_path' => $viaSymlink,
            'symlink_exists' => is_file($viaSymlink) || is_link($viaSymlink),
            'hint_403' => (! $webReadable && $absolute !== null && is_file($absolute))
                ? 'فایل هست ولی کاربر وب (اغلب www-data) نمی‌تواند بخواند → php artisan barbin:storage-repair'
                : null,
            'hint_404' => ($absolute === null)
                ? 'فایل روی دیسک public نیست → barbin:publish-product-images یا بارگذاری مجدد'
                : null,
        ];
    }

    /**
     * @return list<string>
     */
    public static function formatMediaInspect(array $info): array
    {
        $lines = [
            'relative: '.$info['relative'],
            'absolute: '.($info['absolute'] ?? '—'),
            'exists: '.(! empty($info['exists']) ? 'yes' : 'no'),
            'php readable: '.(! empty($info['php_readable']) ? 'yes' : 'no'),
            'web user: '.$info['web_user'],
            'web readable: '.(! empty($info['web_readable']) ? 'yes' : 'no'),
            'owner: '.($info['owner'] ?? '—'),
            'perms: '.($info['perms'] ?? '—'),
            'browser URL: '.($info['browser_url'] ?? '—'),
            'via public/storage: '.($info['symlink_file_path'] ?? '—'),
        ];
        if (! empty($info['hint_403'])) {
            $lines[] = '→ '.$info['hint_403'];
        }
        if (! empty($info['hint_404'])) {
            $lines[] = '→ '.$info['hint_404'];
        }

        return $lines;
    }

    private static function pathReadableAsUser(?string $absolute, string $user): bool
    {
        if ($absolute === null || ! is_file($absolute)) {
            return false;
        }
        if ($user === 'unknown' || $user === '') {
            return is_readable($absolute);
        }
        $cmd = 'test -r '.escapeshellarg($absolute);
        if ($user !== 'root') {
            $cmd = 'su -s /bin/sh '.escapeshellarg($user).' -c '.escapeshellarg($cmd);
        }
        $code = 1;
        @exec($cmd.' 2>/dev/null', $out, $code);

        return $code === 0;
    }

    public static function formatForConsole(array $report): string
    {
        $lines = [];
        $lines[] = '=== Barbin Storage Diagnostics ===';
        $lines[] = 'Shell (شما در ترمینال): '.$report['shell_user'];
        $lines[] = 'PHP-FPM (وب/Livewire): '.$report['php_user'];
        $lines[] = 'CLI artisan (ترمینال): '.$report['shell_user'];
        $lines[] = 'BARBIN_FILES_DISK: '.$report['barbin_files_disk'];
        $lines[] = '';

        foreach ($report['disks'] as $name => $info) {
            $lines[] = "--- دیسک {$name} ---";
            $lines[] = '  root: '.$info['path'];
            $lines[] = '  exists: '.($info['exists'] ? 'yes' : 'no');
            $lines[] = '  is_dir: '.($info['is_dir'] ? 'yes' : 'no');
            $lines[] = '  is_readable: '.($info['is_readable'] ? 'yes' : 'no');
            $lines[] = '  is_writable: '.($info['is_writable'] ? 'yes' : 'no');
            if ($info['owner'] !== null) {
                $lines[] = '  owner: '.$info['owner'];
            }
            if ($info['perms'] !== null) {
                $lines[] = '  perms: '.$info['perms'];
            }
            if ($info['mount'] ?? false) {
                $lines[] = '  (روی mount جدا — معمولاً نیاز به chown برای کاربر PHP)';
            }
            $lines[] = '';
        }

        foreach ($report['write_probes'] as $disk => $probe) {
            $lines[] = "Probe write [{$disk}]: ".($probe['ok'] ? 'OK' : 'FAIL — '.$probe['error']);
        }

        $link = $report['public_storage_link'] ?? [];
        $lines[] = '';
        $lines[] = '--- public/storage symlink ---';
        $lines[] = '  link: '.($link['link_path'] ?? '—');
        $lines[] = '  exists: '.(! empty($link['exists']) ? 'yes' : 'no');
        $lines[] = '  is_link: '.(! empty($link['is_link']) ? 'yes' : 'no');
        $lines[] = '  target: '.($link['target'] ?? '—');
        $lines[] = '  expected: '.($link['expected'] ?? '—');

        $lines[] = '';
        $lines[] = '=== اگر FAIL بود و root هستید، این‌ها را بزنید ===';
        foreach ($report['fix_as_root'] as $cmd) {
            $lines[] = $cmd;
        }
        $lines[] = '';
        $lines[] = 'سپس: php artisan barbin:ensure-storage';

        return implode("\n", $lines);
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public static function writeProbe(string $diskName, string $relativePath): array
    {
        try {
            StoragePaths::putGeneratedFile($relativePath, 'probe-'.now()->timestamp);

            if (Storage::disk($diskName)->exists($relativePath)) {
                Storage::disk($diskName)->delete($relativePath);
            }

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * کاربر pool اپ (نه root داخل artisan).
     */
    public static function webPhpUser(): string
    {
        $line = shell_exec("ps aux 2>/dev/null | grep 'php-fpm: pool' | grep -v grep | head -1");
        if (is_string($line) && preg_match('/^\s*(\S+)/', $line, $m)) {
            $user = $m[1];
            if ($user !== 'root') {
                return $user;
            }
        }

        return 'www-data';
    }

    /**
     * @param  array<string, string>  $disks
     * @return list<string>
     */
    private static function fixCommands(array $disks, string $phpUser, string $shellUser): array
    {
        $user = $phpUser;
        if ($user === 'root' || $user === 'unknown') {
            $user = 'www-data';
        }
        $cmds = [];

        foreach (array_unique(array_values($disks)) as $root) {
            if ($root === '') {
                continue;
            }
            $cmds[] = "mkdir -p {$root}";
            $cmds[] = "chown -R {$user}:{$user} {$root}";
            $cmds[] = "chmod -R ug+rwx {$root}";
        }

        $publicRoot = (string) config('filesystems.disks.public.root');
        if ($publicRoot !== '') {
            $cmds[] = "mkdir -p {$publicRoot}/product-images-uploads {$publicRoot}/livewire-tmp {$publicRoot}/product-images {$publicRoot}/branding";
        }
        $link = public_path('storage');
        if ($publicRoot !== '') {
            $cmds[] = "ln -sfn {$publicRoot} {$link}";
        }

        $storage = storage_path();
        $cmds[] = "mkdir -p {$storage}/framework/cache {$storage}/framework/sessions {$storage}/framework/views {$storage}/logs {$storage}/app/logs";
        $cmds[] = "chown -R {$user}:{$user} {$storage}";
        $cmds[] = "chmod -R ug+rwx {$storage}";
        $cmds[] = 'find '.$storage." -type d -exec chmod ug+rwx {} \\;";
        $cmds[] = 'php artisan optimize:clear';
        $cmds[] = 'php artisan barbin:ensure-storage';

        return $cmds;
    }

    private static function phpProcessUser(): string
    {
        if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
            $info = posix_getpwuid(posix_geteuid());

            return $info['name'] ?? 'uid:'.posix_geteuid();
        }

        $user = @get_current_user();

        return $user !== '' ? $user : 'unknown';
    }

    private static function shellUser(): string
    {
        $whoami = trim((string) shell_exec('whoami 2>/dev/null'));

        return $whoami !== '' ? $whoami : self::phpProcessUser();
    }

    /**
     * @return array<string, mixed>
     */
    private static function inspectPath(string $path, string $diskName): array
    {
        $owner = null;
        $perms = null;

        if (is_file($path) || is_dir($path)) {
            $perms = substr(sprintf('%o', @fileperms($path)), -4);
            if (function_exists('posix_getpwuid')) {
                $stat = @stat($path);
                if ($stat !== false) {
                    $pw = posix_getpwuid($stat['uid']);
                    $owner = $pw['name'] ?? (string) $stat['uid'];
                }
            }
        }

        $isMount = is_dir($path) && is_readable('/proc/mounts')
            && str_contains((string) @file_get_contents('/proc/mounts'), $path);

        return [
            'disk' => $diskName,
            'path' => $path,
            'exists' => file_exists($path),
            'is_dir' => is_dir($path),
            'is_readable' => is_readable($path),
            'is_writable' => is_writable($path),
            'owner' => $owner,
            'perms' => $perms,
            'mount' => $isMount,
        ];
    }
}