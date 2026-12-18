<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout;

use ErnestDefoe\Lookout\Support\Stats;
use Flarum\Foundation\AbstractServiceProvider;

/** One Stats per request (it memoises a member's numbers for the dashboard). */
class StatsServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(Support\Stats::class);
    }
}
