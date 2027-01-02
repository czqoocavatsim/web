<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\Training\Instructing\Records\TrainingSession;
use App\Models\Training\Instructing\Students\StudentAvailabilitySlot;
use App\Notifications\Training\Instructing\NewSessionScheduledStudent;
use App\Services\AvailabilityQueue;
use App\Services\AvailabilityRules;
use App\Services\DiscordClient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Students put the times (Zulu) they can train onto a calendar; instructors pick a block up and it becomes their training session.
 * Open to students, instructors, senior staff and administrators only (see the route group).
 */
class AvailabilityCalendarController extends Controller
{
    private function student()
    {
        $s = auth()->user()->studentProfile;

        return $s && $s->current ? $s : null;
    }

    private function instructor()
    {
        $i = auth()->user()->instructorProfile;

        return $i && $i->current ? $i : null;
    }

    private function isStaff(): bool
    {
        return auth()->user()->hasAnyRole(['Instructor', 'Senior Staff', 'Administrator']);
    }

    public function index(AvailabilityQueue $queue)
    {
        $student = $this->student();
        $staff = $this->isStaff();
        abort_unless($student || $staff, 403);

        $waiting = $queue->waiting();
        $positions = [];
        foreach ($waiting as $w) {
            $positions[$w['student_id']] = $w['position'];
        }

        $mine = [];
        $passed = false;
        if ($student) {
            $passed = $queue->hasPassed($student->id);
            $mine = StudentAvailabilitySlot::with('trainingSession')->where('student_id', $student->id)->where('ends_at', '>', Carbon::now('UTC'))->orderBy('starts_at')->get();
        }

        $list = [];
        if ($staff) {
            $open = StudentAvailabilitySlot::with('trainingSession')->whereIn('student_id', array_keys($positions) ?: [0])->where('ends_at', '>', Carbon::now('UTC'))->orderBy('starts_at')->get()->filter(fn ($s) => ! $s->isPickedUp())->groupBy('student_id');
            $students = \App\Models\Training\Instructing\Students\Student::with('user')->whereIn('id', array_keys($positions) ?: [0])->get()->keyBy('id');
            foreach ($waiting as $w) {
                $s = $students[$w['student_id']] ?? null;
                if (! $s || ! $s->user) {
                    continue;
                }
                $slots = $open[$w['student_id']] ?? collect();
                $list[] = [
                    'position' => $w['position'],
                    'name' => $s->user->fullName('FLC'),
                    'passed_at' => $w['passed_at'],
                    'open' => $slots->count(),
                    'next' => $slots->first() ? $slots->first()->starts_at : null,
                ];
            }
        }

        return view('training.availability-calendar', [
            'student' => $student,
            'passed' => $passed,
            'position' => $student ? ($positions[$student->id] ?? null) : null,
            'waitingCount' => count($waiting),
            'mine' => $mine,
            'list' => $list,
            'isStaff' => $staff,
            'canPick' => (bool) $this->instructor(),
            'note' => AvailabilityRules::POSITION_NOTE,
            'maxOpen' => AvailabilityRules::MAX_OPEN_SLOTS,
        ]);
    }

    /** JSON for the calendar. Students get their own blocks only; staff get every waiting student's open blocks and the picked ones. */
    public function events(Request $request, AvailabilityQueue $queue)
    {
        $student = $this->student();
        $staff = $this->isStaff();
        abort_unless($student || $staff, 403);

        try {
            $from = Carbon::parse($request->get('start'))->setTimezone('UTC');
            $to = Carbon::parse($request->get('end'))->setTimezone('UTC');
        } catch (\Throwable $e) {
            return response()->json([], 422);
        }

        $q = StudentAvailabilitySlot::with(['trainingSession.instructor.user', 'student.user'])->where('ends_at', '>', $from)->where('starts_at', '<', $to);
        $positions = $staff ? $queue->positions() : [];
        if (! $staff) {
            $q->where('student_id', $student->id);
        }

        $out = [];
        foreach ($q->get() as $slot) {
            $picked = $slot->isPickedUp();
            $mineSlot = $student && $slot->student_id === $student->id;
            if ($staff && ! $picked && ! isset($positions[$slot->student_id])) {
                continue; // a student who is no longer waiting has nothing left for an instructor to pick up
            }
            $name = $slot->student && $slot->student->user ? $slot->student->user->fullName('FLC') : 'Student';
            if ($picked) {
                $by = optional(optional($slot->trainingSession->instructor)->user)->fullName('FL');
                $title = $mineSlot && ! $staff ? 'Session booked'.($by ? ' with '.$by : '') : $name.($by ? ' - '.$by : '');
                $colour = '#28a745';
            } elseif ($staff) {
                $title = '#'.$positions[$slot->student_id].' '.$name;
                $colour = '#2a5fb0';
            } else {
                $title = 'Available';
                $colour = '#2a5fb0';
            }
            $out[] = [
                'id' => $slot->id,
                'title' => $title,
                'start' => $slot->starts_at->copy()->setTimezone('UTC')->format('Y-m-d\TH:i:s\Z'),
                'end' => $slot->ends_at->copy()->setTimezone('UTC')->format('Y-m-d\TH:i:s\Z'),
                'color' => $colour,
                'extendedProps' => [
                    'picked' => $picked,
                    'mine' => $mineSlot,
                    'student' => $staff ? $name : null,
                    'position' => $staff ? ($positions[$slot->student_id] ?? null) : null,
                    'note' => $staff || $mineSlot ? $slot->note : null,
                    'startsZ' => $slot->starts_at->copy()->setTimezone('UTC')->format('D j M H:i').'Z',
                    'endsZ' => $slot->ends_at->copy()->setTimezone('UTC')->format('D j M H:i').'Z',
                    'startTime' => $slot->starts_at->copy()->setTimezone('UTC')->format('H:i'),
                    'endTime' => $slot->ends_at->copy()->setTimezone('UTC')->format('H:i'),
                    'startMs' => $slot->starts_at->getTimestamp() * 1000,
                    'endMs' => $slot->ends_at->getTimestamp() * 1000,
                    'sessionMinutes' => AvailabilityRules::SESSION_MINUTES,
                    'pickUrl' => $staff && ! $picked ? route('training.availability-calendar.pick', $slot->id) : null,
                    'deleteUrl' => $mineSlot && ! $picked ? route('training.availability-calendar.delete', $slot->id) : null,
                ],
            ];
        }

        return response()->json($out);
    }

    public function store(Request $request, AvailabilityQueue $queue)
    {
        $student = $this->student();
        abort_unless($student, 403, 'Only current students can add availability.');
        if (! $queue->hasPassed($student->id)) {
            return back()->with('error', 'Pass the entrance exam first - your availability can be added once you have passed it.');
        }

        [$start, $end, $error] = AvailabilityRules::parse($request->get('date'), $request->get('from'), $request->get('to'));
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        $note = trim((string) $request->get('note', ''));
        $note = $note === '' ? null : mb_substr($note, 0, 200);

        $existing = StudentAvailabilitySlot::where('student_id', $student->id)->where('ends_at', '>', Carbon::now('UTC'))->get();
        if ($existing->count() >= AvailabilityRules::MAX_OPEN_SLOTS) {
            return back()->withInput()->with('error', 'You already have '.AvailabilityRules::MAX_OPEN_SLOTS.' blocks on the calendar. Remove one that no longer works before adding more.');
        }
        foreach ($existing as $e) {
            if (AvailabilityRules::overlaps($start, $end, $e->starts_at, $e->ends_at)) {
                return back()->withInput()->with('error', 'That overlaps a block you already added ('.$e->starts_at->format('D j M H:i').'Z - '.$e->ends_at->format('H:i').'Z).');
            }
        }

        StudentAvailabilitySlot::create(['student_id' => $student->id, 'starts_at' => $start, 'ends_at' => $end, 'note' => $note]);

        return redirect()->route('training.availability-calendar')->with('success', 'Added '.$start->format('D j M H:i').'Z - '.$end->format('H:i').'Z.');
    }

    public function destroy($slotId)
    {
        $student = $this->student();
        abort_unless($student, 403);
        $slot = StudentAvailabilitySlot::where('student_id', $student->id)->findOrFail($slotId);
        if ($slot->isPickedUp()) {
            return back()->with('error', 'An instructor has already picked that block up. Contact them in your training thread if you can no longer make it.');
        }
        $slot->delete();

        return redirect()->route('training.availability-calendar')->with('success', 'Removed.');
    }

    /** An instructor takes a block: a training session is booked for them inside it. */
    public function pick(Request $request, AvailabilityQueue $queue, $slotId)
    {
        $instructor = $this->instructor();
        abort_unless($instructor, 403, 'Only instructors can pick up a session.');

        $time = trim((string) $request->get('start_time', ''));
        if ($time !== '' && ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            return back()->with('error', 'Enter the start time in Zulu, like 19:30.');
        }
        $endTime = trim((string) $request->get('end_time', ''));
        if ($endTime !== '' && ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $endTime)) {
            return back()->with('error', 'Enter the end time in Zulu, like 21:30.');
        }

        $session = null;
        $error = null;
        $sessionEndText = '';
        DB::transaction(function () use ($slotId, $time, $endTime, $queue, $instructor, &$session, &$error, &$sessionEndText) {
            $slot = StudentAvailabilitySlot::with('trainingSession')->lockForUpdate()->find($slotId);
            if (! $slot || $slot->isPickedUp()) {
                $error = 'Someone has just picked that block up (or the student removed it).';

                return;
            }
            if (! isset($queue->positions()[$slot->student_id])) {
                $error = 'That student is no longer on the waiting list.';

                return;
            }
            $start = $slot->starts_at->copy()->setTimezone('UTC');
            $chosen = $start->copy();
            if ($time !== '') {
                $chosen = Carbon::createFromFormat('Y-m-d H:i', $start->format('Y-m-d').' '.$time, 'UTC');
                if ($chosen->lessThan($start)) {
                    $chosen->addDay();
                }
            }
            $blockEnd = $slot->ends_at->copy()->setTimezone('UTC');
            $wantedEnd = null;
            if ($endTime !== '') {
                $wantedEnd = Carbon::createFromFormat('Y-m-d H:i', $chosen->format('Y-m-d').' '.$endTime, 'UTC');
            }
            [$sessionEnd, $rangeError] = AvailabilityRules::sessionRange($chosen, $wantedEnd, $start, $blockEnd);
            if ($rangeError) {
                $error = $rangeError;

                return;
            }
            if ($chosen->lessThanOrEqualTo(Carbon::now('UTC'))) {
                $error = 'That start time has already passed.';

                return;
            }
            $sessionEndText = $sessionEnd->format('H:i');
            $session = TrainingSession::create([
                'student_id' => $slot->student_id,
                'instructor_id' => $instructor->id,
                'scheduled_time' => $chosen->format('Y-m-d H:i:s'),
                'position_id' => 1,
            ]);
            $slot->training_session_id = $session->id;
            $slot->save();
        });

        if ($error) {
            return back()->with('error', $error);
        }

        $this->notify($session);

        return redirect()->route('training.admin.instructing.training-sessions.view', $session->id)->with('success', 'You picked up the session ('.$session->scheduled_time->format('H:i').'Z - '.$sessionEndText.'Z). The student has been told.');
    }

    /** Same messages as booking a session by hand; a Discord problem never undoes the booking. */
    private function notify(TrainingSession $session): void
    {
        try {
            $session->student->user->notify(new NewSessionScheduledStudent($session, 'training'));
        } catch (\Throwable $e) {
            Log::warning('Availability pick-up: student notification failed: '.$e->getMessage());
        }
        try {
            $when = $session->scheduled_time->copy()->setTimezone('UTC');
            $discord = new DiscordClient();
            $discord->sendMessageWithEmbed(config('app.env') == 'local' ? intval(config('services.discord.web_logs')) : intval(config('services.discord.instructors')), 'New training session scheduled #'.$session->id, $session->instructor->user->fullName('FLC').' picked up '.$session->student->user->fullName('FLC').' from the availability calendar for '.$when->format('D j M Y H:i').'Z.');
            $discord = new DiscordClient();
            $discord->sendEmbedInTrainingThread($session->student->user->id, 'New Training Session Booked', 'A training session has been created for you on <t:'.$when->timestamp.':F> with <@'.$session->instructor->user->discord_user_id.'>, picked from your availability.

If you have any questions, please reach out to the Instructor in this Training Thread.');
        } catch (\Throwable $e) {
            Log::warning('Availability pick-up: Discord notification failed: '.$e->getMessage());
        }
    }
}
