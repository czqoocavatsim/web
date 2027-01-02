<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Rules for the student availability calendar, kept free of the database so they can be tested on their own.
 * Every time in and out of here is UTC (Zulu).
 */
class AvailabilityRules
{
    public const MIN_MINUTES = 30;
    public const MAX_MINUTES = 12 * 60;
    public const MAX_DAYS_AHEAD = 90;
    public const MAX_OPEN_SLOTS = 30;
    /** A training session an instructor picks up inside a block runs this long. */
    public const SESSION_MINUTES = 120;

    /**
     * Turn what a student typed (a date and two Zulu times) into a start and end, or explain what is wrong.
     * An end at or before the start means the next day, so a block can run across midnight Zulu.
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?string} start, end, error
     */
    public static function parse(?string $date, ?string $from, ?string $to, ?Carbon $now = null): array
    {
        $now = ($now ?: Carbon::now('UTC'))->copy()->setTimezone('UTC');
        $date = trim((string) $date);
        $from = trim((string) $from);
        $to = trim((string) $to);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $from) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $to)) {
            return [null, null, 'Enter a date and two times in Zulu (UTC), like 19:00 and 21:00.'];
        }
        try {
            $start = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$from, 'UTC');
            $end = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$to, 'UTC');
        } catch (\Throwable $e) {
            return [null, null, 'That date is not valid.'];
        }
        if ($start->format('Y-m-d') !== $date) {
            return [null, null, 'That date is not valid.'];
        }
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }
        $minutes = $start->diffInMinutes($end);
        if ($minutes < self::MIN_MINUTES) {
            return [null, null, 'Each block must be at least '.self::MIN_MINUTES.' minutes long.'];
        }
        if ($minutes > self::MAX_MINUTES) {
            return [null, null, 'Each block can be at most '.(self::MAX_MINUTES / 60).' hours long. Add more than one block instead.'];
        }
        if ($end->lessThanOrEqualTo($now)) {
            return [null, null, 'That time has already passed (times are Zulu, currently '.$now->format('H:i').'Z).'];
        }
        if ($start->greaterThan($now->copy()->addDays(self::MAX_DAYS_AHEAD))) {
            return [null, null, 'You can add availability up to '.self::MAX_DAYS_AHEAD.' days ahead.'];
        }

        return [$start, $end, null];
    }

    /** Do two blocks share any time? Touching end to start is not an overlap. */
    public static function overlaps(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): bool
    {
        return $aStart->lessThan($bEnd) && $bStart->lessThan($aEnd);
    }

    /**
     * Put students in the order they should be helped: whoever passed the exam first is first.
     * Input rows need 'student_id' and 'passed_at' (a Carbon); ties go to the lower student id so the order never jumps about.
     *
     * @param  array<int, array{student_id:int, passed_at:Carbon}>  $rows
     * @return array<int, int> student id => position (1 is the longest wait)
     */
    public static function positions(array $rows): array
    {
        usort($rows, function ($a, $b) {
            $c = $a['passed_at']->getTimestamp() <=> $b['passed_at']->getTimestamp();

            return $c !== 0 ? $c : $a['student_id'] <=> $b['student_id'];
        });
        $out = [];
        foreach ($rows as $i => $r) {
            $out[$r['student_id']] = $i + 1;
        }

        return $out;
    }

    /** Is a chosen session start inside the student's block (start included, end excluded)? */
    public static function withinBlock(Carbon $chosen, Carbon $start, Carbon $end): bool
    {
        return $chosen->greaterThanOrEqualTo($start) && $chosen->lessThan($end);
    }

    /**
     * The session an instructor wants inside a student's block: it starts at $chosen and ends at $end (or, with no end, 2 hours later but never past the block).
     * It has to start inside the block, finish by the block's end and last at least the shortest block a student can add.
     * An end at or before the start means the next day, as for the student's own blocks.
     *
     * @return array{0: ?Carbon, 1: ?string} end, error
     */
    public static function sessionRange(Carbon $chosen, ?Carbon $end, Carbon $blockStart, Carbon $blockEnd): array
    {
        if (! self::withinBlock($chosen, $blockStart, $blockEnd)) {
            return [null, 'Pick a start time inside the block ('.$blockStart->format('H:i').'Z - '.$blockEnd->format('H:i').'Z).'];
        }
        if ($end === null) {
            $end = $chosen->copy()->addMinutes(self::SESSION_MINUTES);
            if ($end->greaterThan($blockEnd)) {
                $end = $blockEnd->copy();
            }
        } elseif ($end->lessThanOrEqualTo($chosen)) {
            $end = $end->copy()->addDay();
        }
        if ($end->greaterThan($blockEnd)) {
            return [null, 'The session has to finish inside the block, by '.$blockEnd->format('H:i').'Z.'];
        }
        if ($chosen->diffInMinutes($end) < self::MIN_MINUTES) {
            return [null, 'A session must be at least '.self::MIN_MINUTES.' minutes long.'];
        }

        return [$end, null];
    }

    /** Fixed wording shown to students next to their place in the list. */
    public const POSITION_NOTE = 'Your place is set by the date and time you passed the entrance exam, so the longest wait is first. While the waiting list is in use, your place is not a promise of the next session: your time zone and the hours you can train may not line up with an instructor who is free, so someone further back may be picked up before you.';
}
