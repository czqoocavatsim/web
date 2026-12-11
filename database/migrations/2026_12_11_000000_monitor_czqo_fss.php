<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Gander Radio is trialled as CZQO_FSS until 1 January 2027. Sessions are only logged (and currency hours only credited)
// for positions listed in monitored_positions, so CZQO_FSS has to be there. The old CZQO_CTR entries are left in place.
return new class extends Migration
{
    public function up()
    {
        if (!DB::table('monitored_positions')->where('identifier', 'CZQO_FSS')->exists()) {
            DB::table('monitored_positions')->insert([
                'identifier' => 'CZQO_FSS',
                'staff_only' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        DB::table('monitored_positions')->where('identifier', 'CZQO_FSS')->delete();
    }
};
