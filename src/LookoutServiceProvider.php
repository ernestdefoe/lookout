<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Foundation\Config;
use Illuminate\Database\Capsule\Manager;

/**
 * Registers the `lookout` database connection: Lookout's own database (the checker's), when
 * config.php has a "lookout" block, or config-lookout.php beside it returns one:
 *
 *   'lookout' => ['host' => 'lookout-db', 'database' => 'lookout', 'username' => 'lookout_web',
 *                 'password' => '…', 'self_hosts' => ['ernestdefoe.online', …], 'own_domains' => [...],
 *                 'status_url' => 'https://uptime.ernestdefoe.online'],
 *
 * Without it (tests, a plain install) the models use the forum's own connection and the
 * migrations create the tables there. Laravel connects lazily: nothing is opened until a
 * Lookout page asks, so normal forum pages pay nothing.
 */
class LookoutServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->extend(Manager::class, function (Manager $manager): Manager {
            $cfg = LookoutConfig::db($this->container->make(Config::class));
            if ($cfg !== null) {
                $manager->addConnection($cfg, 'lookout');
            }

            return $manager;
        });
    }
}
