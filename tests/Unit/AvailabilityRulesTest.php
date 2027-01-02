<?php

namespace Tests\Unit;

use App\Services\AvailabilityRules;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AvailabilityRulesTest extends TestCase
{
    private function now(): Carbon
    {
        return Carbon::create(2027, 1, 1, 17, 0, 0, 'UTC');
    }

    public function test_a_normal_block_is_read_as_zulu()
    {
        [$s, $e, $err] = AvailabilityRules::parse('2027-01-02', '19:00', '21:30', $this->now());
        $this->assertNull($err);
        $this->assertSame('2027-01-02 19:00', $s->format('Y-m-d H:i'));
        $this->assertSame('2027-01-02 21:30', $e->format('Y-m-d H:i'));
        $this->assertSame('UTC', $s->timezoneName);
    }

    public function test_a_block_can_run_past_midnight_zulu()
    {
        [$s, $e, $err] = AvailabilityRules::parse('2027-01-02', '22:00', '01:00', $this->now());
        $this->assertNull($err);
        $this->assertSame('2027-01-03 01:00', $e->format('Y-m-d H:i'));
    }

    public function test_bad_input_is_refused()
    {
        foreach ([['', '19:00', '20:00'], ['2027-01-02', '7pm', '20:00'], ['2027-01-02', '19:00', '25:00'], ['2027-02-30', '19:00', '20:00'], ['02/01/2027', '19:00', '20:00']] as $c) {
            $this->assertNotNull(AvailabilityRules::parse($c[0], $c[1], $c[2], $this->now())[2], implode(' ', $c));
        }
    }

    public function test_too_short_and_too_long_are_refused()
    {
        $this->assertNotNull(AvailabilityRules::parse('2027-01-02', '19:00', '19:15', $this->now())[2]);
        $this->assertNull(AvailabilityRules::parse('2027-01-02', '19:00', '19:30', $this->now())[2]);
        $this->assertNull(AvailabilityRules::parse('2027-01-02', '08:00', '20:00', $this->now())[2]);
        $this->assertNotNull(AvailabilityRules::parse('2027-01-02', '08:00', '20:30', $this->now())[2]);
    }

    public function test_the_past_and_the_far_future_are_refused()
    {
        $this->assertNotNull(AvailabilityRules::parse('2027-01-01', '10:00', '12:00', $this->now())[2]);
        $this->assertNull(AvailabilityRules::parse('2027-01-01', '16:00', '18:00', $this->now())[2], 'still running now');
        $this->assertNotNull(AvailabilityRules::parse('2027-06-01', '19:00', '20:00', $this->now())[2]);
    }

    public function test_the_current_time_in_another_zone_is_still_judged_in_utc()
    {
        $local = Carbon::create(2027, 1, 1, 12, 30, 0, 'America/Halifax'); // 16:30Z
        $this->assertNotNull(AvailabilityRules::parse('2027-01-01', '15:00', '16:00', $local)[2]);
        $this->assertNull(AvailabilityRules::parse('2027-01-01', '16:00', '17:00', $local)[2]);
    }

    public function test_overlap_ignores_blocks_that_only_touch()
    {
        $t = fn ($h) => Carbon::create(2027, 1, 2, $h, 0, 0, 'UTC');
        $this->assertTrue(AvailabilityRules::overlaps($t(19), $t(21), $t(20), $t(22)));
        $this->assertTrue(AvailabilityRules::overlaps($t(19), $t(23), $t(20), $t(21)));
        $this->assertFalse(AvailabilityRules::overlaps($t(19), $t(21), $t(21), $t(23)));
        $this->assertFalse(AvailabilityRules::overlaps($t(19), $t(21), $t(15), $t(19)));
    }

    public function test_the_longest_wait_is_first_and_ties_are_stable()
    {
        $d = fn ($day, $h = 12) => Carbon::create(2026, 12, $day, $h, 0, 0, 'UTC');
        $pos = AvailabilityRules::positions([
            ['student_id' => 7, 'passed_at' => $d(20)],
            ['student_id' => 3, 'passed_at' => $d(5, 9)],
            ['student_id' => 9, 'passed_at' => $d(5, 8)],
            ['student_id' => 4, 'passed_at' => $d(20)],
        ]);
        $this->assertSame([9 => 1, 3 => 2, 4 => 3, 7 => 4], $pos);
    }

    public function test_only_the_exact_second_of_a_time_zone_shift_does_not_reorder()
    {
        $a = Carbon::create(2026, 12, 5, 9, 0, 0, 'UTC');
        $b = Carbon::create(2026, 12, 5, 5, 30, 0, 'America/Halifax'); // 09:30Z
        $this->assertSame([1 => 1, 2 => 2], AvailabilityRules::positions([['student_id' => 2, 'passed_at' => $b], ['student_id' => 1, 'passed_at' => $a]]));
    }

    public function test_a_pick_time_must_sit_inside_the_block()
    {
        $s = Carbon::create(2027, 1, 2, 19, 0, 0, 'UTC');
        $e = Carbon::create(2027, 1, 2, 21, 0, 0, 'UTC');
        $this->assertTrue(AvailabilityRules::withinBlock($s->copy(), $s, $e));
        $this->assertTrue(AvailabilityRules::withinBlock($s->copy()->addMinutes(119), $s, $e));
        $this->assertFalse(AvailabilityRules::withinBlock($e->copy(), $s, $e));
        $this->assertFalse(AvailabilityRules::withinBlock($s->copy()->subMinute(), $s, $e));
    }

    public function test_a_session_range_has_to_sit_inside_the_block()
    {
        $s = Carbon::create(2027, 1, 2, 9, 0, 0, 'UTC');
        $e = Carbon::create(2027, 1, 2, 14, 0, 0, 'UTC');
        $at = fn ($h, $m = 0) => Carbon::create(2027, 1, 2, $h, $m, 0, 'UTC');

        [$end, $err] = AvailabilityRules::sessionRange($at(10), $at(12), $s, $e);
        $this->assertNull($err);
        $this->assertSame('12:00', $end->format('H:i'));

        [$end] = AvailabilityRules::sessionRange($at(10), null, $s, $e);          // no end: 2 hours
        $this->assertSame('12:00', $end->format('H:i'));
        [$end] = AvailabilityRules::sessionRange($at(13), null, $s, $e);          // capped at the block end
        $this->assertSame('14:00', $end->format('H:i'));

        $this->assertNotNull(AvailabilityRules::sessionRange($at(8, 59), $at(11), $s, $e)[1]);
        $this->assertNotNull(AvailabilityRules::sessionRange($at(14), $at(15), $s, $e)[1]);
        $this->assertNotNull(AvailabilityRules::sessionRange($at(12), $at(14, 1), $s, $e)[1]);
        $this->assertNotNull(AvailabilityRules::sessionRange($at(10), $at(10, 20), $s, $e)[1]);
    }

    public function test_the_note_tells_students_their_place_is_not_a_promise()
    {
        $this->assertStringContainsString('time zone', AvailabilityRules::POSITION_NOTE);
        $this->assertStringContainsString('passed the entrance exam', AvailabilityRules::POSITION_NOTE);
    }
}
