<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Support;

use ErnestDefoe\Lookout\LookoutConfig;

/**
 * First-line checks on what a member types, for clear messages in the form. The checker's
 * TargetGuard is the real safety net (it resolves names and refuses private addresses on
 * every hop); this only refuses what we can tell from the text.
 */
class Targets
{
    public const HTTP_PORTS = [80, 443, 8080, 8443];
    public const TCP_PORTS = [21, 22, 110, 143, 465, 587, 993, 995, 3306, 5432, 6379, 80, 443, 8080, 8443];

    public function __construct(private readonly LookoutConfig $config)
    {
    }

    /** @return string|null an error message, or null when acceptable */
    public function urlProblem(string $url, bool $staff): ?string
    {
        $p = parse_url(trim($url));
        if ($p === false || ! isset($p['scheme'], $p['host'])) {
            return 'Enter a full address, starting with https://';
        }
        if (! in_array(strtolower($p['scheme']), ['http', 'https'], true)) {
            return 'Only http:// and https:// addresses can be checked.';
        }
        if (isset($p['user']) || isset($p['pass'])) {
            return 'Leave the user name and password out of the address.';
        }
        if (isset($p['port']) && ! in_array($p['port'], self::HTTP_PORTS, true)) {
            return 'Websites can be checked on ports 80, 443, 8080 and 8443.';
        }

        return $this->hostProblem((string) $p['host'], $staff, true);
    }

    public function tcpProblem(string $host, int $port): ?string
    {
        if ($port === 25) {
            return 'Port 25 can’t be checked (it’s blocked for mail abuse). Use 465 or 587 for a mail server.';
        }
        if (! in_array($port, self::TCP_PORTS, true)) {
            return 'That port isn’t on the list we check.';
        }

        return $this->hostProblem($host, false, false);
    }

    public function hostProblem(string $host, bool $staff, bool $web): ?string
    {
        $host = strtolower(rtrim(trim($host, '[]'), '.'));
        if ($host === '' || ! str_contains($host, '.')) {
            return 'Enter a domain name, like forum.example.com.';
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return 'Use the site’s domain name, not an IP address.';
        }
        if (preg_match('/(^|\.)(localhost|local|internal|lan|home|test|invalid|example)$/', $host) === 1) {
            return 'That isn’t a public domain name.';
        }
        if ($this->isOwnDomain($host)) {
            // only Lookout staff, only exact listed names, only websites
            if ($staff && $web && in_array($host, $this->config->selfHosts(), true)) {
                return null;
            }

            return 'Sites on ernestdefoe.online’s own domains can’t be added.';
        }

        return null;
    }

    public function isOwnDomain(string $host): bool
    {
        $host = strtolower(rtrim($host, '.'));
        foreach ($this->config->ownDomains() as $d) {
            if ($host === $d || str_ends_with($host, '.'.$d)) {
                return true;
            }
        }

        return false;
    }

    public function isSelfHost(string $host): bool
    {
        return in_array(strtolower($host), $this->config->selfHosts(), true);
    }
}
