<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Access;

use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/** Incidents belong to monitors: visible only for the actor's own monitors. */
class ScopeOwnIncidents
{
    /** @param Builder<\Illuminate\Database\Eloquent\Model> $query */
    public function __invoke(User $actor, Builder $query): void
    {
        if ($actor->isGuest()) {
            $query->whereIn($query->getModel()->getQualifiedKeyName(), []); // guests see nothing

            return;
        }
        $db = $query->getModel()->getConnection();
        $query->whereIn('monitor_id', $db->table('lookout_monitors')->where('user_id', $actor->id)->select('id'));
    }
}
