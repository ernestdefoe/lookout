<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Support;

use Carbon\Carbon;
use Flarum\User\User;

/**
 * What a member may do. Free: 5 monitors, every 5 minutes (2 monitors while the account is
 * under 7 days old). Lookout staff: no limits, 1-minute checks. Pro comes later and will
 * raise these through a group the Depot / Client Area grants.
 */
final class Plan
{
    public const FREE_MONITORS = 5;
    public const NEW_ACCOUNT_MONITORS = 2;
    public const NEW_ACCOUNT_DAYS = 7;
    public const FREE_INTERVAL = 300;
    public const STAFF_INTERVAL = 60;
    public const STATUS_PAGES = 1;

    public static function isStaff(User $actor): bool
    {
        return ! $actor->isGuest() && $actor->hasPermission('ernestdefoe-lookout.staff');
    }

    public static function maxMonitors(User $actor): int
    {
        if (self::isStaff($actor)) {
            return 500;
        }
        $joined = $actor->joined_at;
        if ($joined !== null && Carbon::parse($joined)->gt(Carbon::now()->subDays(self::NEW_ACCOUNT_DAYS))) {
            return self::NEW_ACCOUNT_MONITORS;
        }

        return self::FREE_MONITORS;
    }

    public static function minInterval(User $actor): int
    {
        return self::isStaff($actor) ? self::STAFF_INTERVAL : self::FREE_INTERVAL;
    }

    public static function maxStatusPages(User $actor): int
    {
        return self::isStaff($actor) ? 20 : self::STATUS_PAGES;
    }
}
