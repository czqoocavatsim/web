<?php

namespace Tests\Unit;

use App\Http\Controllers\Network\VnaaatsHoursController;
use PHPUnit\Framework\TestCase;

class VnaaatsHoursSectorTest extends TestCase
{
    public function test_sector_comes_from_the_callsign_prefix()
    {
        $this->assertSame('Gander', VnaaatsHoursController::sectorOf('CZQO_FSS'));
        $this->assertSame('Gander', VnaaatsHoursController::sectorOf('czqx_ctr'));
        $this->assertSame('Shanwick', VnaaatsHoursController::sectorOf('EGGX_CTR'));
        $this->assertSame('New York', VnaaatsHoursController::sectorOf('KZWY_FSS'));
        $this->assertSame('New York', VnaaatsHoursController::sectorOf('NY_CTR'));
        $this->assertSame('', VnaaatsHoursController::sectorOf('EISN_CTR'));
        $this->assertSame('', VnaaatsHoursController::sectorOf('NAT_FSS'));
        $this->assertSame('', VnaaatsHoursController::sectorOf(null));
    }
}
