<?php

namespace App\Jobs;

use App\Models\Training\Instructing\Students\Student;
use App\Models\Training\Instructing\Students\StudentAvailabilitySlot;
use App\Services\AvailabilityDigest;
use App\Services\AvailabilityQueue;
use App\Services\DiscordClient;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Every Monday at 00:00Z: the week's availability of the students who are waiting, day by day, in the training Discord channel.
 */
class PostWeeklyAvailability implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function backoff()
    {
        return [300];
    }

    /** Blocks (open ones, for waiting students) that touch the seven days starting at $weekStart. */
    public function blocks(Carbon $weekStart): array
    {
        $positions = app(AvailabilityQueue::class)->positions();
        if (! $positions) {
            return [];
        }
        $slots = StudentAvailabilitySlot::with('trainingSession')->whereIn('student_id', array_keys($positions))
            ->where('ends_at', '>', $weekStart)->where('starts_at', '<', $weekStart->copy()->addDays(7))->orderBy('starts_at')->get()
            ->filter(fn ($s) => ! $s->isPickedUp());
        $students = Student::with('user')->whereIn('id', $slots->pluck('student_id')->unique()->all() ?: [0])->get()->keyBy('id');

        $out = [];
        foreach ($slots as $s) {
            $user = optional($students->get($s->student_id))->user;
            if (! $user) {
                continue;
            }
            $out[] = ['name' => $user->fullName('FL'), 'position' => $positions[$s->student_id], 'starts' => $s->starts_at, 'ends' => $s->ends_at];
        }

        return $out;
    }

    public function handle()
    {
        $weekStart = Carbon::now('UTC')->startOfDay();
        $days = AvailabilityDigest::days($this->blocks($weekStart), $weekStart);

        $fields = [];
        $total = 0;
        foreach ($days as $d) {
            $total += count($d['lines']) + $d['more'];
            $fields[] = ['name' => $d['label'], 'value' => AvailabilityDigest::fieldText($d)];
        }
        $waiting = count(app(AvailabilityQueue::class)->positions());
        $description = $total === 0
            ? 'No waiting student has added availability for this week. ('.$waiting.' waiting)'
            : 'Availability added by waiting students, day by day. All times are Zulu (UTC). The number is their place in the waiting list (longest wait first). Instructors can pick a block up on the training availability calendar: '.route('training.availability-calendar');

        (new DiscordClient())->sendMessageWithEmbedFields(
            config('services.discord.availability_channel'),
            'Student availability: week of '.$weekStart->format('j M Y'),
            $description,
            $fields,
            $waiting.' student(s) waiting'
        );
    }
}
