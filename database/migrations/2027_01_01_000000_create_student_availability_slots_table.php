<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A block of time (in UTC/Zulu) when a student says they can train.
 * An instructor "picks up" a slot by scheduling a training session inside it (training_session_id).
 * If that session is later cancelled the slot is open again.
 */
class CreateStudentAvailabilitySlotsTable extends Migration
{
    public function up()
    {
        Schema::create('student_availability_slots', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('student_id')->index();
            $table->dateTime('starts_at')->index(); // UTC
            $table->dateTime('ends_at');            // UTC
            $table->string('note', 200)->nullable();
            $table->unsignedBigInteger('training_session_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('student_availability_slots');
    }
}
