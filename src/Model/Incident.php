<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Model;

use Flarum\Database\ScopeVisibilityTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One outage (written by the checker).
 *
 * @property int $id
 * @property int $monitor_id
 * @property float $started_at
 * @property float|null $ended_at
 * @property string|null $error
 * @property string|null $detail
 * @property bool $confirmed
 * @property-read Monitor|null $monitor
 */
class Incident extends LookoutModel
{
    use ScopeVisibilityTrait;

    protected $table = 'lookout_incidents';

    public $timestamps = false;

    protected $casts = [
        'monitor_id' => 'integer',
        'started_at' => 'float',
        'ended_at' => 'float',
        'confirmed' => 'boolean',
    ];

    /** @return BelongsTo<Monitor, $this> */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }
}
