<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout;

use Flarum\Foundation\Config;

/**
 * Reads Lookout's server settings: config.php's "lookout" block, or else config-lookout.php
 * beside it (returning the same array). Never the settings table: these are server facts,
 * not something an admin form should change. The separate file exists because some Docker
 * entrypoints rewrite every 'host' / 'password' line in config.php on boot.
 */
final class LookoutConfig
{
    /** Set by the service provider's caller in tests; null = read config.php. */
    private static ?bool $separate = null;

    /** @return array<string, mixed>|null */
    public static function db(Config $config): ?array
    {
        $c = self::block($config);
        if (! isset($c['host'], $c['database'], $c['username'])) {
            return null;
        }

        return [
            'driver' => $c['driver'] ?? 'mariadb',
            'host' => $c['host'],
            'port' => $c['port'] ?? 3306,
            'database' => $c['database'],
            'username' => $c['username'],
            'password' => $c['password'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'engine' => 'InnoDB',
        ];
    }

    /** True when Lookout's tables live in their own database (production). */
    public static function separate(): bool
    {
        return self::$separate ??= self::db(resolve(Config::class)) !== null;
    }

    /** @return list<string> exact names of our own sites that STAFF monitors may check */
    public static function selfHosts(): array
    {
        return self::list('self_hosts');
    }

    /** @return list<string> our own domains: no member may add or verify them, or any subdomain */
    public static function ownDomains(): array
    {
        return self::list('own_domains');
    }

    public static function channelKey(): ?string
    {
        $k = self::block(resolve(Config::class))['channel_key'] ?? null;

        return is_string($k) && $k !== '' ? $k : null;
    }

    public static function statusUrl(): string
    {
        $c = self::block(resolve(Config::class));

        return rtrim(is_string($c['status_url'] ?? null) ? $c['status_url'] : 'https://uptime.ernestdefoe.online', '/');
    }

    /** @return list<string> */
    private static function list(string $key): array
    {
        $v = self::block(resolve(Config::class))[$key] ?? [];

        return is_array($v) ? array_values(array_map(fn (mixed $h): string => strtolower(\ErnestDefoe\Lookout\Support\Val::str($h)), $v)) : [];
    }

    /** @var array<string, mixed>|null */
    private static ?array $file = null;

    /** @return array<string, mixed> */
    private static function block(Config $config): array
    {
        $c = $config['lookout'] ?? null;
        if (is_array($c)) {
            return \ErnestDefoe\Lookout\Support\Val::map($c);
        }
        if (self::$file === null) {
            $path = resolve(\Flarum\Foundation\Paths::class)->base.'/config-lookout.php';
            $loaded = is_file($path) ? include $path : [];
            self::$file = \ErnestDefoe\Lookout\Support\Val::map($loaded);
        }

        return self::$file;
    }
}
