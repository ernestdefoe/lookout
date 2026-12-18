<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Api;

use Carbon\Carbon;
use ErnestDefoe\Lookout\Model\Domain;
use ErnestDefoe\Lookout\Support\Targets;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Foundation\ValidationException;
use Flarum\User\Exception\PermissionDeniedException;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as BaseContext;

/**
 * `lookout-domains`: the domains a member is proving they own.
 *
 * POST {domain, method}          a new code; the checker tries it within a minute
 * PATCH {method?, check: true}   "Check now": back to pending, the checker tries again
 *
 * The proving itself (DNS TXT, file, meta tag) happens in the checker, never in this request.
 *
 * @extends AbstractDatabaseResource<Domain>
 */
class DomainResource extends AbstractDatabaseResource
{
    public function __construct(private readonly Targets $targets)
    {
    }

    public function type(): string
    {
        return 'lookout-domains';
    }

    public function model(): string
    {
        return Domain::class;
    }

    /** @param Builder<Domain> $query */
    public function scope(Builder $query, BaseContext $context): void
    {
        $query->whereVisibleTo($context->getActor());
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()->authenticated()->defaultSort('domain')->paginate(50, 200),
            Endpoint\Show::make()->authenticated(),
            Endpoint\Create::make()->authenticated()->can('ernestdefoe-lookout.use'),
            Endpoint\Update::make()->authenticated(),
            Endpoint\Delete::make()->authenticated(),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Str::make('domain')->requiredOnCreate()->writableOnCreate()->maxLength(253),
            Schema\Str::make('method')->requiredOnCreate()->writable()->in(['dns', 'file', 'meta']),
            Schema\Str::make('token'),
            Schema\Str::make('status'),
            Schema\Str::make('detail'),
            Schema\Boolean::make('check')->writable()->get(fn (): bool => false)->set(function (Domain $d, mixed $value): void {
                if ($value !== true) {
                    return;
                }
                // each check makes our verifier fetch the member's domain: at most one every 30 s
                if ($d->checked_at !== null && $d->checked_at->gt(Carbon::now()->subSeconds(30))) {
                    throw new ValidationException(['check' => 'We just checked. Try again in half a minute.']);
                }
                $d->status = 'pending';
                $d->detail = null;
            }),
            Schema\DateTime::make('verifiedAt')->property('verified_at'),
            Schema\DateTime::make('checkedAt')->property('checked_at'),
        ];
    }

    /** @return list<\Flarum\Api\Sort\SortColumn> */
    public function sorts(): array
    {
        return [
            \Flarum\Api\Sort\SortColumn::make('domain'),
        ];
    }

    /** @param Context $context */
    public function creating(object $model, BaseContext $context): ?object
    {
        $actor = $context->getActor();
        $domain = strtolower(rtrim(trim((string) $model->domain), '.'));
        $domain = (string) preg_replace('#^https?://#', '', $domain);
        $domain = explode('/', $domain)[0];
        $problem = $this->targets->hostProblem($domain, false, false); // no one verifies our own domains, staff included
        if ($problem !== null) {
            throw new ValidationException(['domain' => $problem]);
        }
        if (Domain::query()->where('user_id', $actor->id)->where('domain', $domain)->exists()) {
            throw new ValidationException(['domain' => 'You’ve already added that domain.']);
        }
        if (Domain::query()->where('user_id', $actor->id)->count() >= 25) {
            throw new ValidationException(['domain' => 'That’s the most domains one account can add.']);
        }
        $model->domain = $domain;
        $model->user_id = $actor->id;
        $model->token = bin2hex(random_bytes(8));
        $model->status = 'pending';
        $model->created_at = Carbon::now();

        return $model;
    }

    /** @param Context $context */
    public function updating(object $model, BaseContext $context): ?object
    {
        if ($model->user_id !== $context->getActor()->id) {
            throw new PermissionDeniedException();
        }

        return $model;
    }

    /** @param Context $context */
    public function deleting(object $model, BaseContext $context): void
    {
        if ($model->user_id !== $context->getActor()->id) {
            throw new PermissionDeniedException();
        }
        // its monitors stop: they are no longer proven to be the member's
        $model->getConnection()->table('lookout_monitors')
            ->where('user_id', $model->user_id)->where('verify_domain', $model->domain)->where('staff', 0)
            ->update(['verified_at' => null, 'verify_domain' => null]);
    }
}
