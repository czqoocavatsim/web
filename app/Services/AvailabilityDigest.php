<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * The week's student availability, laid out day by day in Zulu, for the Monday post in Discord.
 * Kept free of the database and Discord so it can be tested on its own.
 */
class AvailabilityDigest
{
    public const MAX_LINES_PER_DAY = 12;
    public const FIELD_LIMIT = 1000; // Discord allows 1024 characters in an embed field

    /**
     * @param  array<int, array{name:string, position:int, starts:Carbon, ends:Carbon}>  $blocks
     * @return array<int, array{label:string, date:string, lines:array<int,string>, more:int}> seven days from $weekStart (a Monday 00:00Z)
     */
    public static function days(array $blocks, Carbon $weekStart): array
    {
        $weekStart = $weekStart->copy()->setTimezone('UTC')->startOfDay();
        $days = [];
        for ($d = 0; $d < 7; $d++) {
            $from = $weekStart->copy()->addDays($d);
            $to = $from->copy()->addDay();
            $rows = [];
            foreach ($blocks as $b) {
                $s = $b['starts']->copy()->setTimezone('UTC');
                $e = $b['ends']->copy()->setTimezone('UTC');
                if ($s->greaterThanOrEqualTo($to) || $e->lessThanOrEqualTo($from)) {
                    continue;
                }
                $cs = $s->greaterThan($from) ? $s : $from;
                $ce = $e->lessThan($to) ? $e : $to;
                $rows[] = [
                    'pos' => $b['position'],
                    'start' => $cs,
                    'text' => '#'.$b['position'].' '.$b['name'].' '.$cs->format('H:i').'-'.($ce->equalTo($to) ? '24:00' : $ce->format('H:i')).'Z',
                ];
            }
            // Earliest time first within the day; the waiting-list number is in front of each name
            usort($rows, function ($a, $b) {
                return [$a['start']->getTimestamp(), $a['pos']] <=> [$b['start']->getTimestamp(), $b['pos']];
            });
            $lines = array_column($rows, 'text');
            $more = max(0, count($lines) - self::MAX_LINES_PER_DAY);
            $days[] = [
                'label' => $from->format('l j M'),
                'date' => $from->format('Y-m-d'),
                'lines' => array_slice($lines, 0, self::MAX_LINES_PER_DAY),
                'more' => $more,
            ];
        }

        return $days;
    }

    /** One embed field's text for a day, always inside Discord's limit. */
    public static function fieldText(array $day): string
    {
        if (! $day['lines']) {
            return 'Nobody';
        }
        $text = implode("\n", $day['lines']);
        if ($day['more'] > 0) {
            $text .= "\n...and ".$day['more'].' more';
        }
        if (mb_strlen($text) > self::FIELD_LIMIT) {
            $cut = mb_substr($text, 0, self::FIELD_LIMIT - 20);
            $text = mb_substr($cut, 0, (int) mb_strrpos($cut, "\n"))."\n...and more";
        }

        return $text;
    }
}
