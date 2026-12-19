<?php

namespace App\Console\Commands;

use App\Models\Network\MonitoredPosition;
use App\Models\Network\SessionLog;
use App\Models\Roster\RosterMember;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * One-off: credit the time controllers spent on CZQO_FSS before that position was monitored.
 * Currency is worked out from session_logs (see ProcessRosterInactivity), so this writes one session per controller.
 * Totals are from https://stats.vatsim.net/search/CZQO_FSS on 2026-12-11 (about 03:08 UTC).
 *
 *   php artisan czqo:backfill-fss          shows what it would do and changes nothing
 *   php artisan czqo:backfill-fss --commit does it (once; it refuses to run a second time)
 */
class BackfillCzqoFssHours extends Command
{
    protected $signature = 'czqo:backfill-fss {--commit : write the sessions}';
    protected $description = 'Credit CZQO_FSS time from before the position was monitored (one-off, dry run by default)';

    private const TOTALS = [
        1449712 => '01:25:49', 1809927 => '01:11:32', 1579020 => '01:53:48', 1530183 => '01:03:22',
        1501375 => '02:29:34', 1523442 => '01:07:08', 1564592 => '02:17:47', 1336362 => '00:00:37',
        1248145 => '01:50:35', 1314768 => '00:17:54', 1200795 => '00:34:25', 1298912 => '00:05:56',
        1317981 => '00:00:57',
    ];
    private const MARKER = 'czqo_fss_backfill.done';

    public function handle()
    {
        $commit = (bool) $this->option('commit');
        if ($commit && Storage::exists(self::MARKER)) {
            $this->error('Already run (' . trim(Storage::get(self::MARKER)) . '). Delete storage/app/' . self::MARKER . ' only if you really mean to run it again.');
            return 1;
        }

        $position = MonitoredPosition::where('identifier', 'CZQO_FSS')->first();
        $now = Carbon::now();
        $total = 0.0;

        foreach (self::TOTALS as $cid => $hms) {
            [$h, $m, $s] = array_map('intval', explode(':', $hms));
            $hours = $h + $m / 60 + $s / 3600;
            $member = RosterMember::where('cid', $cid)->first();
            $counts = $member && in_array($member->certification, ['certified', 'training']);

            $this->line(sprintf('%d  %s  %.3f h  %s', $cid, $hms, $hours,
                !$member ? 'not on the roster (session logged, no roster hours)' : ($counts ? 'roster: ' . $member->certification : 'roster: ' . $member->certification . ' (session logged)')));

            if (!$commit) {
                continue;
            }
            SessionLog::create([
                'cid' => $cid,
                'callsign' => 'CZQO_FSS',
                'session_start' => $now->copy()->subSeconds((int) round($hours * 3600)),
                'session_end' => $now,
                'duration' => $hours,
                'emails_sent' => 0,
                'monitored_position_id' => $position ? $position->id : null,
                'roster_member_id' => $member ? $member->id : null,
                'discord_id' => 0,
            ]);
            if ($counts) {
                $member->currency += $hours;
                $member->monthly_hours += $hours;
                $member->activateIfCurrencyMet();
                $member->save();
            }
            $total += $hours;
        }

        if ($commit) {
            Storage::put(self::MARKER, $now->toDateTimeString());
            $this->info(sprintf('Done: %d sessions, %.2f hours.', count(self::TOTALS), $total));
        } else {
            $this->comment('Dry run only. Run again with --commit to write these.');
        }
        return 0;
    }
}
