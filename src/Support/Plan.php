<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Support;

use Carbon\Carbon;
use ErnestDefoe\Lookout\LookoutConfig;
use Flarum\User\User;

/**
 * What a member may do. Free: 5 monitors every 5 minutes (2 while the account is under 7 days
 * old). Lookout staff: no plan limits, 1-minute checks. Numbers come from LookoutConfig::limit().
 * Pro will raise them through a group the Depot / Client Area grants.
 */
class Plan
{
    public function __construct(private readonly LookoutConfig $config)
    {
    }

    public static function isStaff(User $actor): bool
    {
        return ! $actor->isGuest() && $actor->hasPermission('ernestdefoe-lookout.staff');
    }

    public function maxMonitors(User $actor): int
    {
        if (self::isStaff($actor)) {
            return $this->config->limit('staff_monitors');
        }
        $joined = $actor->joined_at;
        if ($joined !== null && Carbon::parse($joined)->gt(Carbon::now()->subDays($this->config->limit('new_account_days')))) {
            return $this->config->limit('new_account_monitors');
        }

        return $this->config->limit('free_monitors');
    }

    public function minInterval(User $actor): int
    {
        return $this->config->limit(self::isStaff($actor) ? 'staff_interval' : 'free_interval');
    }

    public function maxStatusPages(User $actor): int
    {
        return $this->config->limit(self::isStaff($actor) ? 'staff_status_pages' : 'status_pages');
    }
}
