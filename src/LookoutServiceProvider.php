<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout;

use ErnestDefoe\Lookout\Model\LookoutModel;
use Flarum\Foundation\AbstractServiceProvider;
use Illuminate\Database\Capsule\Manager;

/**
 * Registers the `lookout` database connection (Lookout's own database, the checker's) when
 * config.php has a "lookout" block, or config-lookout.php beside it returns one:
 *
 *   ['host' => 'lookout-db-1', 'database' => 'lookout', 'username' => 'lookout_forum', 'password' => '…',
 *    'channel_key' => '<base64 32 bytes>', 'status_url' => 'https://uptime.ernestdefoe.online',
 *    'own_domains' => [...], 'self_hosts' => [...]]
 *
 * Without it (tests, a plain install) the models use the forum's own connection and the migration
 * creates the tables there. Laravel connects lazily: nothing is opened until a Lookout page asks,
 * so normal forum pages pay nothing. Also binds the per-request Stats memo.
 */
class LookoutServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(LookoutConfig::class);
        $this->container->singleton(Support\Stats::class);

        $this->container->extend(Manager::class, function (Manager $manager): Manager {
            $db = $this->container->make(LookoutConfig::class)->db();
            if ($db !== null) {
                $manager->addConnection($db, 'lookout');
            }

            return $manager;
        });
    }

    public function boot(LookoutConfig $config): void
    {
        LookoutModel::useConnection($config->separate() ? 'lookout' : null);
    }
}
