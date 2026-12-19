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
}
