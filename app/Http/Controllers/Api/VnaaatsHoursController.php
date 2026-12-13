<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Network\SessionLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Oceanic controlling hours of one controller, for the vNAAATS start-up screen (https://vnaaats.com).
 * They come from session_logs, so only the positions listed in monitored_positions count, and only since the site started logging them.
 *
 *   GET /api/vnaaats/hours/{cid}     header X-VNAAATS-Secret: the value of VNAAATS_HOURS_SECRET (the same one is set on the vNAAATS server)
 */
class VnaaatsHoursController extends Controller
{
    public function show(Request $request, $cid)
    {
        $secret = (string) config('vnaaats.hours_secret');
        $given = (string) $request->header('X-VNAAATS-Secret');
        if ($secret === '' || !hash_equals($secret, $given)) {
            abort(404); // switched off, or wrong secret: nothing to see
        }
        if (!ctype_digit((string) $cid)) {
            return response()->json(['error' => 'bad cid'], 400);
        }

        $now = Carbon::now('UTC');
        $yearStart = $now->copy()->startOfYear();
        $monthStart = $now->copy()->startOfMonth();

        $all = 0.0;
        $year = 0.0;
        $month = 0.0;
        $perPosition = [];

        SessionLog::where('cid', (int) $cid)->orderBy('id')->chunk(500, function ($sessions) use (&$all, &$year, &$month, &$perPosition, $now, $yearStart, $monthStart) {
            foreach ($sessions as $s) {
                $start = Carbon::parse($s->session_start, 'UTC');
                if ($s->duration !== null) {
                    $hours = (float) $s->duration;
                } elseif ($s->session_end) {
                    $hours = max(0, Carbon::parse($s->session_end, 'UTC')->diffInSeconds($start)) / 3600;
                } else {
                    $hours = max(0, $now->diffInSeconds($start)) / 3600; // still connected
                }
                $all += $hours;
                if ($start->gte($yearStart)) {
                    $year += $hours;
                    $perPosition[$s->callsign] = ($perPosition[$s->callsign] ?? 0) + $hours;
                }
                if ($start->gte($monthStart)) {
                    $month += $hours;
                }
            }
        });

        arsort($perPosition);
        $positions = [];
        foreach (array_slice($perPosition, 0, 6, true) as $callsign => $hours) {
            if ($hours >= 0.05) {
                $positions[] = ['position' => $callsign, 'hours' => round($hours, 1)];
            }
        }

        return response()->json([
            'cid' => (int) $cid,
            'since' => $yearStart->format('Y-m-d'),
            'hours' => round($year, 1),
            'hoursMonth' => round($month, 1),
            'hoursAll' => round($all, 1),
            'positions' => $positions,
        ]);
    }
}
