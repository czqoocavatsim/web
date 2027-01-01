<?php

namespace Tests\Unit;

use App\Services\AvailabilityDigest;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AvailabilityDigestTest extends TestCase
{
    private function z(string $s): Carbon
    {
        return Carbon::parse($s, 'UTC');
    }

    private function block(string $name, int $pos, string $a, string $b): array
    {
        return ['name' => $name, 'position' => $pos, 'starts' => $this->z($a), 'ends' => $this->z($b)];
    }

    public function test_seven_days_from_the_monday_are_labelled()
    {
        $days = AvailabilityDigest::days([], $this->z('2027-01-04 00:00'));
        $this->assertCount(7, $days);
        $this->assertSame('Monday 4 Jan', $days[0]['label']);
        $this->assertSame('Sunday 10 Jan', $days[6]['label']);
        $this->assertSame('Nobody', AvailabilityDigest::fieldText($days[0]));
    }

    public function test_blocks_land_on_their_day_earliest_first_with_the_place_in_the_list()
    {
        $days = AvailabilityDigest::days([
            $this->block('Bob', 2, '2027-01-05 20:00', '2027-01-05 22:00'),
            $this->block('Alice', 1, '2027-01-05 18:30', '2027-01-05 19:30'),
            $this->block('Cara', 3, '2027-01-07 09:00', '2027-01-07 10:00'),
        ], $this->z('2027-01-04'));
        $this->assertSame(['#1 Alice 18:30-19:30Z', '#2 Bob 20:00-22:00Z'], $days[1]['lines']);
        $this->assertSame(['#3 Cara 09:00-10:00Z'], $days[3]['lines']);
        $this->assertSame([], $days[0]['lines']);
    }

    public function test_a_block_across_midnight_shows_on_both_days()
    {
        $days = AvailabilityDigest::days([$this->block('Bob', 1, '2027-01-05 22:00', '2027-01-06 01:00')], $this->z('2027-01-04'));
        $this->assertSame(['#1 Bob 22:00-24:00Z'], $days[1]['lines']);
        $this->assertSame(['#1 Bob 00:00-01:00Z'], $days[2]['lines']);
    }

    public function test_a_block_from_before_the_week_is_clipped_and_one_after_is_ignored()
    {
        $days = AvailabilityDigest::days([
            $this->block('Bob', 1, '2027-01-03 23:00', '2027-01-04 02:00'),
            $this->block('Cara', 2, '2027-01-11 10:00', '2027-01-11 12:00'),
        ], $this->z('2027-01-04'));
        $this->assertSame(['#1 Bob 00:00-02:00Z'], $days[0]['lines']);
        $this->assertSame(1, array_sum(array_map(fn ($d) => count($d['lines']), $days)));
    }

    public function test_times_given_in_another_zone_are_shown_in_zulu()
    {
        $b = ['name' => 'Bob', 'position' => 1, 'starts' => Carbon::parse('2027-01-05 15:00', 'America/Halifax'), 'ends' => Carbon::parse('2027-01-05 17:00', 'America/Halifax')]; // 19:00Z-21:00Z
        $this->assertSame(['#1 Bob 19:00-21:00Z'], AvailabilityDigest::days([$b], $this->z('2027-01-04'))[1]['lines']);
    }

    public function test_a_busy_day_is_cut_to_fit_a_discord_field()
    {
        $blocks = [];
        for ($i = 1; $i <= 40; $i++) {
            $blocks[] = $this->block('A very long student name number '.$i, $i, '2027-01-05 10:00', '2027-01-05 11:00');
        }
        $day = AvailabilityDigest::days($blocks, $this->z('2027-01-04'))[1];
        $this->assertCount(AvailabilityDigest::MAX_LINES_PER_DAY, $day['lines']);
        $this->assertSame(28, $day['more']);
        $text = AvailabilityDigest::fieldText($day);
        $this->assertLessThanOrEqual(1024, mb_strlen($text));
        $this->assertStringContainsString('...and 28 more', $text);
    }
}
