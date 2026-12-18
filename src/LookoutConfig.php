<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout;

use Flarum\Foundation\Config;

/**
 * Reads the optional "lookout" block of config.php (never the settings table: these are
 * server facts, not something an admin form should change).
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

    public static function statusUrl(): string
    {
        $c = self::block(resolve(Config::class));

        return rtrim(is_string($c['status_url'] ?? null) ? $c['status_url'] : 'https://uptime.ernestdefoe.online', '/');
    }

    /** @return list<string> */
    private static function list(string $key): array
    {
        $v = self::block(resolve(Config::class))[$key] ?? [];

        return is_array($v) ? array_values(array_map(fn ($h) => strtolower((string) $h), $v)) : [];
    }

    /** @return array<string, mixed> */
    private static function block(Config $config): array
    {
        $c = $config['lookout'] ?? null;

        return is_array($c) ? $c : [];
    }
}
