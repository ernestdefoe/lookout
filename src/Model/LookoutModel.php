<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Model;

use Flarum\Database\AbstractModel;

/**
 * Base for Lookout's tables: on the `lookout` connection in production, on the forum's own in
 * tests (LookoutServiceProvider::boot decides). Never joined to forum tables in SQL (they may be
 * in another database): users are loaded separately, by id.
 */
abstract class LookoutModel extends AbstractModel
{
    private static ?string $lookoutConnection = null;

    public static function useConnection(?string $name): void
    {
        self::$lookoutConnection = $name;
    }

    /** True when Lookout's tables live in their own database (the migration then does nothing). */
    public static function separate(): bool
    {
        return self::$lookoutConnection !== null;
    }

    public function getConnectionName(): ?string
    {
        return self::$lookoutConnection ?? parent::getConnectionName();
    }
}
