<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Model;

use ErnestDefoe\Lookout\LookoutConfig;
use Flarum\Database\AbstractModel;

/**
 * Base for Lookout's tables: on the `lookout` connection in production, on the forum's own in
 * tests. Never joined to forum tables in SQL (they may be in another database): users are
 * loaded separately, by id.
 */
abstract class LookoutModel extends AbstractModel
{
    public function getConnectionName(): ?string
    {
        return LookoutConfig::separate() ? 'lookout' : parent::getConnectionName();
    }
}
