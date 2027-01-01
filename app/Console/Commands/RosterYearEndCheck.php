<?php

namespace App\Console\Commands;

use App\Models\Network\SessionLog;
use App\Models\Roster\RosterMember;
use App\Services\DiscordClient;
use App\Services\RosterRemovalService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Year-end roster check: certified controllers who did not log their required hours in the calendar year are removed.
 *
 *   php artisan roster:year-end --year=2026                    DRY RUN: lists everyone and what would happen, changes nothing
 *   php artisan roster:year-end --year=2026 --discord          same, and also posts the list to the server-log channel
 *   php artisan roster:year-end --year=2026 --apply            removes the people listed as REMOVE
 *   php artisan roster:year-end --year=2026 --apply --only=1234567,7654321   removes only those CIDs
 *
 * Hours are worked out again from session_logs for that whole year (student sessions excluded, as in the nightly
 * job) and are never taken from the stored currency, which is reset every New Year. The required hours are 6, or 3 if
 * certified in July-September, or 0 if certified in October-December of that year. Exactly the required hours passes.
 */
class RosterYearEndCheck extends Command
{
    protected $signature = 'roster:year-end
        {--year= : calendar year to check (default: last year during January, otherwise this year)}
        {--apply : really remove the members (without this nothing is changed)}
        {--only= : with --apply, remove only these CIDs (comma separated)}
        {--force : with --apply, allow removing more than a quarter of the certified roster}
        {--discord : post the report to the server-log Discord channel}';

    protected $description = 'Year-end roster currency check (dry run unless --apply)';

    public function handle(): int
    {
        $now = Carbon::now();
        $year = (int) ($this->option('year') ?: ($now->month === 1 ? $now->year - 1 : $now->year));
        $apply = (bool) $this->option('apply');

        if ($apply && $year >= $now->year) {
            $this->error("Refusing to remove anyone: {$year} has not finished yet.");
            return 1;
        }

        $start = Carbon::create($year, 1, 1, 0, 0, 0);
        $end = $start->copy()->addYear();

        $totalSessions = SessionLog::where('created_at', '>=', $start)->where('created_at', '<', $end)->count();
        $this->info("Checking {$year} ({$totalSessions} session logs in that year).");
        if ($totalSessions === 0) {
            $this->error('There are no session logs for that year, so nobody can be judged. Stopping.');
            return 1;
        }

        $rows = [];
        $remove = [];
        $members = RosterMember::where('certification', 'certified')->orderBy('cid')->get();

        foreach ($members as $member) {
            $required = $member->requiredHoursForYear($year);
            if ($required === null) {
                continue; // certified after the year being checked
            }

            $hours = (float) SessionLog::where('cid', $member->cid)
                ->where('created_at', '>=', $start)->where('created_at', '<', $end)
                ->where(function ($q) {
                    $q->whereNull('is_student')->orWhere('is_student', '!=', 1);
                })
                ->sum('duration');

            $name = $member->user ? $member->user->fullName('FLC') : '(no user record)';
            $below = $member->isBelowRequirementFor($hours, $year);
            $result = 'ok';
            if ($below && !$member->user) {
                $result = 'SKIP (no user record, check by hand)';
            } elseif ($below) {
                $result = 'REMOVE';
                $remove[] = $member;
            }

            $rows[] = [$member->cid, $name, $required, round($hours, 2), round((float) $member->currency, 2), $member->active ? 'Active' : 'Inactive', $result];
        }

        $this->table(['CID', 'Name', 'Needed', 'Hours ' . $year, 'Stored', 'Status', 'Result'], $rows);
        $this->info(count($members) . ' certified, ' . count($remove) . ' would be removed.');

        if ($this->option('discord')) {
            $this->postReport($year, $rows, $apply ? 'Removed' : 'Dry run, nothing changed');
        }

        if (!$apply) {
            $this->warn('Dry run: nothing was changed. Add --apply to remove the people marked REMOVE.');
            return 0;
        }

        if ($this->option('only')) {
            $only = array_map('trim', explode(',', $this->option('only')));
            $remove = array_values(array_filter($remove, fn ($m) => in_array((string) $m->cid, $only, true)));
            $this->info('Limited to --only: ' . count($remove) . ' to remove.');
        } elseif (count($members) > 0 && count($remove) > count($members) * 0.25 && !$this->option('force')) {
            $this->error('That would remove more than a quarter of the certified roster, which looks wrong. Check the list, then use --only or --force.');
            return 1;
        }

        $removed = [];
        foreach ($remove as $member) {
            $cid = $member->cid;
            $name = $member->user->fullName('FLC');
            try {
                (new RosterRemovalService())->remove($member);
                $removed[] = "{$name} ({$cid})";
                $this->info("Removed {$name} ({$cid})");
            } catch (\Throwable $e) {
                $this->error("Could not remove {$name} ({$cid}): " . $e->getMessage());
            }
        }

        if ($removed) {
            (new DiscordClient())->sendMessageWithEmbed(
                env('DISCORD_SERVER_LOGS'),
                'ROSTER: Year-end removals ' . $year,
                "Removed from the roster for not meeting the {$year} activity requirement:\n- " . implode("\n- ", $removed)
            );
        }

        return 0;
    }

    private function postReport(int $year, array $rows, string $title): void
    {
        $lines = [];
        foreach ($rows as $r) {
            $lines[] = "{$r[1]} ({$r[0]}): {$r[3]} of {$r[2]} hrs, {$r[5]}, {$r[6]}";
        }
        $text = implode("\n", $lines);
        (new DiscordClient())->sendMessageWithEmbed(env('DISCORD_SERVER_LOGS'), "ROSTER: Year-end check {$year} ({$title})", mb_substr($text, 0, 3900));
    }
}
