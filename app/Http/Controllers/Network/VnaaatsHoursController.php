<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Network\SessionLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Controller hours for vNAAATS V2 (https://vnaaats.com), so its start-up screen can show a controller's oceanic hours for the
 * year. Only the vNAAATS server may ask: it sends the same shared secret the website uses for personal keys (VNAAATS_ISSUER_SECRET).
 * Returns one controller's hours since 1 January of this year, in total and per sector. Student sessions are not counted.
 */
class VnaaatsHoursController extends Controller
{
    /** Sector from the position's callsign (CZQO_FSS, EGGX_CTR, KZWY_FSS ...); '' when it is not one of the three. */
    public static function sectorOf(?string $callsign): string
    {
        $c = strtoupper((string) $callsign);
        foreach (['CZQO' => 'Gander', 'CZQX' => 'Gander', 'EGGX' => 'Shanwick', 'KZWY' => 'New York', 'NY_' => 'New York'] as $prefix => $name) {
            if (strpos($c, $prefix) === 0) {
                return $name;
            }
        }

        return '';
    }

    public function show(Request $request, $cid)
    {
        $secret = (string) config('vnaaats.issuer_secret');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Issuer-Secret', ''))) {
            return response()->json(['error' => 'not allowed'], 403);
        }
        if (! preg_match('/^\d{1,9}$/', (string) $cid)) {
            return response()->json(['error' => 'bad cid'], 400);
        }

        $from = Carbon::now('UTC')->startOfYear();
        $minutes = ['Gander' => 0, 'Shanwick' => 0, 'New York' => 0, 'Other' => 0];
        $sessions = SessionLog::where('cid', (int) $cid)
            ->where('is_student', false)
            ->whereNotNull('session_end')
            ->where('session_start', '>=', $from)
            ->cursor();
        foreach ($sessions as $s) {
            $key = self::sectorOf($s->callsign) ?: 'Other';
            $minutes[$key] += max(0, $s->session_start->diffInMinutes($s->session_end));
        }

        $hours = array_map(function ($m) { return round($m / 60, 1); }, $minutes);

        return response()->json([
            'cid' => (int) $cid,
            'since' => $from->format('Y-m-d'),
            'hours' => round(array_sum($minutes) / 60, 1),
            'sectors' => ['Gander' => $hours['Gander'], 'Shanwick' => $hours['Shanwick'], 'New York' => $hours['New York']],
        ]);
    }
}
