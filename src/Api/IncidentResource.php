<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Api;

use ErnestDefoe\Lookout\Model\Incident;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as BaseContext;

/**
 * `lookout-incidents`: read-only outages of the member's own monitors.
 * GET /api/lookout-incidents?filter[monitor]=<id>.
 *
 * @extends AbstractDatabaseResource<Incident>
 */
class IncidentResource extends AbstractDatabaseResource
{
    public function type(): string
    {
        return 'lookout-incidents';
    }

    public function model(): string
    {
        return Incident::class;
    }

    /** @param Builder<Incident> $query */
    public function scope(Builder $query, BaseContext $context): void
    {
        $query->whereVisibleTo($context->getActor());
        $filters = \ErnestDefoe\Lookout\Support\Val::map($context->request->getQueryParams()['filter'] ?? null);
        $filter = $filters['monitor'] ?? null;
        if (is_string($filter) && ctype_digit($filter)) {
            $query->where('monitor_id', (int) $filter);
        }
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()->authenticated()->defaultSort('-startedAt')->paginate(20, 100),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Integer::make('monitorId')->property('monitor_id'),
            Schema\Number::make('startedAt')->property('started_at'),
            Schema\Number::make('endedAt')->property('ended_at'),
            Schema\Str::make('error'),
            Schema\Str::make('detail'),
            Schema\Boolean::make('confirmed'),
        ];
    }

    /** @return list<\Flarum\Api\Sort\SortColumn> */
    public function sorts(): array
    {
        return [\Flarum\Api\Sort\SortColumn::make('startedAt')];
    }
}
