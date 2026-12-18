<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Api;

use Carbon\Carbon;
use ErnestDefoe\Lookout\LookoutConfig;
use ErnestDefoe\Lookout\Model\Monitor;
use ErnestDefoe\Lookout\Model\StatusPage;
use ErnestDefoe\Lookout\Support\Plan;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Foundation\ValidationException;
use Flarum\User\Exception\PermissionDeniedException;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as BaseContext;

/**
 * `lookout-status-pages`: a member's status pages. The public page is served by Lookout's own
 * web container at uptime.ernestdefoe.online/<slug>, so it stays up when the forum doesn't.
 *
 * @extends AbstractDatabaseResource<StatusPage>
 */
class StatusPageResource extends AbstractDatabaseResource
{
    public function __construct(private readonly LookoutConfig $config)
    {
    }

    private const RESERVED = ['hb', 'api', 'admin', 'health', 'lookout', 'status', 'assets', 'static', 'www', 'badge', 'login', 'about', 'help'];

    public function type(): string
    {
        return 'lookout-status-pages';
    }

    public function model(): string
    {
        return StatusPage::class;
    }

    /** @param Builder<StatusPage> $query */
    public function scope(Builder $query, BaseContext $context): void
    {
        $query->whereVisibleTo($context->getActor());
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()->authenticated()->paginate(20, 50),
            Endpoint\Create::make()->authenticated()->can('ernestdefoe-lookout.use'),
            Endpoint\Update::make()->authenticated(),
            Endpoint\Delete::make()->authenticated(),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Str::make('slug')->requiredOnCreate()->writable()->regex('/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])$/')->notIn(self::RESERVED),
            Schema\Str::make('title')->requiredOnCreate()->writable()->minLength(1)->maxLength(80),
            Schema\Str::make('description')->writable()->maxLength(255)->nullable(),
            Schema\Boolean::make('isPublic')->property('is_public')->writable(),
            Schema\Arr::make('monitorIds')->writable()
                ->get(fn (StatusPage $p): array => $p->monitorIds())
                ->set(fn (StatusPage $p, array $ids) => $p->setAttribute('monitor_ids', implode(',', array_slice(array_map('intval', $ids), 0, 50)))),
            Schema\Str::make('url')->get(fn (StatusPage $p): string => $this->config->statusUrl().'/'.$p->slug),
        ];
    }

    /** @param Context $context */
    public function creating(object $model, BaseContext $context): ?object
    {
        $actor = $context->getActor();
        if (StatusPage::query()->where('user_id', $actor->id)->count() >= Plan::maxStatusPages($actor)) {
            throw new ValidationException(['slug' => 'Your plan includes '.Plan::maxStatusPages($actor).' status page.']);
        }
        $model->user_id = $actor->id;
        $model->created_at = Carbon::now();

        return $this->check($model);
    }

    /** @param Context $context */
    public function updating(object $model, BaseContext $context): ?object
    {
        if ($model->user_id !== $context->getActor()->id) {
            throw new PermissionDeniedException();
        }

        return $this->check($model);
    }

    /** @param Context $context */
    public function deleting(object $model, BaseContext $context): void
    {
        if ($model->user_id !== $context->getActor()->id) {
            throw new PermissionDeniedException();
        }
    }

    /** Slug free, and only the member's own monitors on their page. */
    private function check(StatusPage $p): StatusPage
    {
        $taken = StatusPage::query()->where('slug', $p->slug)->where('id', '!=', $p->id ?? 0)->exists();
        if ($taken) {
            throw new ValidationException(['slug' => 'That address is taken. Try another.']);
        }
        $ids = $p->monitorIds();
        if ($ids !== []) {
            $own = Monitor::query()->where('user_id', $p->user_id)->whereIn('id', $ids)->pluck('id')->map(fn (mixed $id): int => \ErnestDefoe\Lookout\Support\Val::int($id))->all();
            $p->monitor_ids = implode(',', array_values(array_filter($ids, fn (int $id) => in_array($id, $own, true))));
        }

        return $p;
    }
}
