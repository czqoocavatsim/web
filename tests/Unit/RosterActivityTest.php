<?php

namespace Tests\Unit;

use App\Models\Roster\RosterMember;
use PHPUnit\Framework\TestCase;

class RosterActivityTest extends TestCase
{
    private function member(array $a): RosterMember
    {
        $m = new RosterMember();
        foreach ($a as $k => $v) {
            $m->setAttribute($k, $v);
        }
        return $m;
    }

    public function test_required_hours()
    {
        $this->assertSame(6, $this->member([])->requiredHours());
        $this->assertSame(3, $this->member(['certified_in_q3' => 1])->requiredHours());
        $this->assertSame(0, $this->member(['certified_in_q4' => 1])->requiredHours());
    }

    public function test_becomes_active_the_moment_the_hours_are_met()
    {
        $m = $this->member(['active' => 0, 'currency' => 7.38]);
        $this->assertTrue($m->activateIfCurrencyMet());
        $this->assertEquals(1, $m->active);
    }

    public function test_exactly_the_required_hours_counts()
    {
        $this->assertTrue($this->member(['active' => 0, 'currency' => 6.0])->activateIfCurrencyMet());
    }

    public function test_not_enough_hours_stays_inactive()
    {
        $m = $this->member(['active' => 0, 'currency' => 5.9]);
        $this->assertFalse($m->activateIfCurrencyMet());
        $this->assertEquals(0, $m->active);
    }

    public function test_zero_hours_never_activates_even_with_no_requirement()
    {
        $this->assertFalse($this->member(['active' => 0, 'currency' => 0, 'certified_in_q4' => 1])->activateIfCurrencyMet());
    }

    public function test_an_active_member_is_left_alone()
    {
        $this->assertFalse($this->member(['active' => 1, 'currency' => 9])->activateIfCurrencyMet());
    }

    public function test_year_end_six_hours_needed_normally_and_exactly_six_passes()
    {
        $m = $this->member(['certification' => 'certified', 'date_certified' => '2024-03-01 00:00:00']);
        $this->assertSame(6, $m->requiredHoursForYear(2026));
        $this->assertTrue($m->isBelowRequirementFor(5.99, 2026));
        $this->assertFalse($m->isBelowRequirementFor(6.0, 2026));
        $this->assertFalse($m->isBelowRequirementFor(12.5, 2026));
    }

    public function test_year_end_q3_and_q4_certifications_need_fewer_hours()
    {
        $q3 = $this->member(['certification' => 'certified', 'date_certified' => '2026-08-15 10:00:00']);
        $this->assertSame(3, $q3->requiredHoursForYear(2026));
        $this->assertTrue($q3->isBelowRequirementFor(2.9, 2026));
        $this->assertFalse($q3->isBelowRequirementFor(3.0, 2026));

        $q4 = $this->member(['certification' => 'certified', 'date_certified' => '2026-11-02 10:00:00']);
        $this->assertSame(0, $q4->requiredHoursForYear(2026));
        $this->assertFalse($q4->isBelowRequirementFor(0, 2026));
    }

    public function test_year_end_a_reset_flag_can_never_make_someone_owe_more_than_their_date_says()
    {
        // certified in November but the Q4 flag was already reset to 0 at New Year
        $m = $this->member(['certification' => 'certified', 'certified_in_q4' => 0, 'date_certified' => '2026-11-02 10:00:00']);
        $this->assertSame(0, $m->requiredHoursForYear(2026));
        $this->assertFalse($m->isBelowRequirementFor(0, 2026));
    }

    public function test_year_end_not_certified_yet_that_year_is_never_removed()
    {
        $m = $this->member(['certification' => 'certified', 'date_certified' => '2027-01-01 00:10:00']);
        $this->assertNull($m->requiredHoursForYear(2026));
        $this->assertFalse($m->isBelowRequirementFor(0, 2026));
    }

    public function test_year_end_only_certified_members_can_be_removed()
    {
        foreach (['training', 'not_certified', 'solo'] as $status) {
            $m = $this->member(['certification' => $status, 'date_certified' => '2024-03-01 00:00:00']);
            $this->assertFalse($m->isBelowRequirementFor(0, 2026), $status);
        }
    }
}
