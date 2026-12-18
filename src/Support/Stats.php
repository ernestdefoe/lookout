<?php

declare(strict_types=1);

namespace ErnestDefoe\Lookout\Support;

use Carbon\Carbon;
use ErnestDefoe\Lookout\Model\Monitor;
use Illuminate\Database\ConnectionInterface;

/**
 * Uptime numbers for the dashboard. Loaded once per member per request for ALL their monitors
 * (two queries, however many monitors are listed), then read per monitor from memory.
 */
class Stats
{
    /** @var array<int, array<int, array<int, array{checks:int, fails:int}>>> user id => monitor id => hour index => counts */
    private array $byUser = [];

    private function db(): ConnectionInterface
    {
        return (new Monitor())->getConnection();
    }

    /**
     * 24 hourly cells, oldest first: 'u' up, 'w' some failures, 'd' mostly down, 'n' no data.
     *
     * @return list<string>
     */
    public function bars(Monitor $m): array
    {
        $hours = $this->load($m->user_id)[$m->id] ?? [];
        $out = [];
        for ($i = 0; $i < 24; $i++) {
            $h = $hours[$i] ?? null;
            if ($h === null || $h['checks'] === 0) {
                $out[] = 'n';
            } elseif ($h['fails'] === 0) {
                $out[] = 'u';
            } else {
                $out[] = $h['fails'] * 2 >= $h['checks'] ? 'd' : 'w';
            }
        }

        return $out;
    }

    public function uptime24h(Monitor $m): ?float
    {
        $checks = 0;
        $fails = 0;
        foreach ($this->load($m->user_id)[$m->id] ?? [] as $h) {
            $checks += $h['checks'];
            $fails += $h['fails'];
        }

        return $checks === 0 ? null : round(($checks - $fails) * 100 / $checks, 2);
    }

    private float $loadedAt = 0.0;

    /** @return array<int, array<int, array{checks:int, fails:int}>> monitor id => hour index => counts */
    private function load(int $userId): array
    {
        if (microtime(true) - $this->loadedAt > 30) {
            $this->byUser = []; // a long-lived worker never serves numbers older than 30 s
            $this->loadedAt = microtime(true);
        }
        if (isset($this->byUser[$userId])) {
            return $this->byUser[$userId];
        }
        $db = $this->db();
        $now = Carbon::now('UTC');
        $thisHour = $now->copy()->startOfHour();
        $from = $thisHour->copy()->subHours(23);
        $ids = $db->table('lookout_monitors')->where('user_id', $userId)->select('id');

        $map = [];
        // 23 full hours from the rollup …
        foreach ($db->table('lookout_hourly')->whereIn('monitor_id', $ids)->where('hour', '>=', $from->format('Y-m-d H:i:s'))
            ->get(['monitor_id', 'hour', 'checks', 'fails']) as $r) {
            $idx = (int) floor((Carbon::parse(Val::str($r->hour), 'UTC')->getTimestamp() - $from->getTimestamp()) / 3600);
            if ($idx >= 0 && $idx < 23) {
                $map[Val::int($r->monitor_id)][$idx] = ['checks' => Val::int($r->checks), 'fails' => Val::int($r->fails)];
            }
        }
        // … and the current hour, straight from the raw checks (the rollup hasn't run for it yet)
        foreach ($db->table('lookout_checks')->whereIn('monitor_id', $ids)->where('location', 'box')
            ->where('at', '>=', $thisHour->format('Y-m-d H:i:s'))
            ->groupBy('monitor_id')
            // raw: one grouped count of all, and of failed, checks per monitor (no builder helper for a conditional SUM)
            ->selectRaw('monitor_id, COUNT(*) AS checks, SUM(CASE WHEN ok THEN 0 ELSE 1 END) AS fails')
            ->get() as $r) {
            $map[Val::int($r->monitor_id)][23] = ['checks' => Val::int($r->checks), 'fails' => Val::int($r->fails)];
        }

        return $this->byUser[$userId] = $map;
    }

    /**
     * Response times and failures for one monitor's last 24 h, in 96 slots of 15 minutes.
     *
     * @return list<array{t:int, ms:?int, fail:bool}>
     */
    public function series(Monitor $m): array
    {
        $from = Carbon::now('UTC')->subHours(24);
        $slots = [];
        foreach ($this->db()->table('lookout_checks')->where('monitor_id', $m->id)->where('location', 'box')
            ->where('at', '>=', $from->format('Y-m-d H:i:s'))->orderBy('at')->get(['at', 'ok', 'ms']) as $r) {
            $i = (int) floor((Carbon::parse(Val::str($r->at), 'UTC')->getTimestamp() - $from->getTimestamp()) / 900);
            $i = max(0, min(95, $i));
            $slots[$i] ??= ['sum' => 0, 'n' => 0, 'fail' => false];
            if ((bool) $r->ok && $r->ms !== null) {
                $slots[$i]['sum'] += Val::int($r->ms);
                $slots[$i]['n']++;
            } else {
                $slots[$i]['fail'] = true;
            }
        }
        $out = [];
        for ($i = 0; $i < 96; $i++) {
            $s = $slots[$i] ?? null;
            $out[] = ['t' => $from->getTimestamp() + $i * 900, 'ms' => $s !== null && $s['n'] > 0 ? (int) round($s['sum'] / $s['n']) : null, 'fail' => $s !== null && $s['fail']];
        }

        return $out;
    }
}
