<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Listener;

use ErnestDefoe\Lookout\Event\ItemCreated;
use ErnestDefoe\Lookout\Job\SendItemCreatedNotification;
use Illuminate\Contracts\Queue\Queue;

/** Hands the new item's notification to the queue, off the request. */
class QueueItemNotification
{
    public function __construct(private readonly Queue $queue)
    {
    }

    public function handle(ItemCreated $event): void
    {
        $this->queue->push(new SendItemCreatedNotification($event->item->id));
    }
}
