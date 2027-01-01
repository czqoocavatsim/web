<?php

namespace Tests\Feature;

use App\Http\Controllers\Training\ExamController;
use App\Models\Training\Exams\Exam;
use App\Models\Training\Exams\ExamAttempt;
use App\Models\Training\Instructing\Records\TrainingSession;
use App\Models\Training\Instructing\Students\Student;
use App\Models\Training\Instructing\Students\StudentAvailabilitySlot;
use App\Services\AvailabilityQueue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The waiting list and the slot ownership rules, on a throw-away in-memory database with only the tables they touch. */
class AvailabilityQueueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('exams', function ($t) { $t->increments('id'); $t->string('slug'); $t->timestamps(); });
        Schema::create('exam_attempts', function ($t) {
            $t->increments('id'); $t->unsignedInteger('exam_id'); $t->unsignedInteger('user_id'); $t->string('status');
            $t->dateTime('started_at'); $t->dateTime('submitted_at')->nullable(); $t->timestamps();
        });
        Schema::create('students', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->boolean('current')->default(true); $t->timestamps(); });
        Schema::create('instructor_student_assignments', function ($t) { $t->id(); $t->unsignedBigInteger('instructor_id'); $t->unsignedBigInteger('student_id'); $t->timestamps(); });
        Schema::create('training_sessions', function ($t) {
            $t->id(); $t->unsignedBigInteger('student_id'); $t->unsignedBigInteger('instructor_id'); $t->dateTime('scheduled_time');
            $t->text('remarks')->nullable(); $t->unsignedBigInteger('position_id')->nullable(); $t->boolean('reminder_sent')->default(false); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('student_availability_slots', function ($t) {
            $t->increments('id'); $t->unsignedBigInteger('student_id'); $t->dateTime('starts_at'); $t->dateTime('ends_at');
            $t->string('note', 200)->nullable(); $t->unsignedBigInteger('training_session_id')->nullable(); $t->timestamps();
        });
        $this->exam = Exam::create(['slug' => ExamController::SLUG]);
    }

    private function student(int $userId, ?string $passedAt, bool $current = true): Student
    {
        $s = Student::create(['user_id' => $userId, 'current' => $current]);
        if ($passedAt) {
            ExamAttempt::create(['exam_id' => $this->exam->id, 'user_id' => $userId, 'status' => 'passed', 'started_at' => $passedAt, 'submitted_at' => $passedAt]);
        }

        return $s;
    }

    public function test_the_earliest_pass_is_first_and_only_passed_current_students_are_listed()
    {
        $late = $this->student(10, '2026-12-20 12:00:00');
        $early = $this->student(11, '2026-12-02 08:00:00');
        $mid = $this->student(12, '2026-12-10 18:30:00');
        $this->student(13, null);                                  // has not passed
        $this->student(14, '2026-12-01 00:00:00', false);          // not a current student
        ExamAttempt::create(['exam_id' => $this->exam->id, 'user_id' => 10, 'status' => 'failed', 'started_at' => '2026-11-01 10:00:00', 'submitted_at' => '2026-11-01 10:30:00']);

        $pos = (new AvailabilityQueue())->positions();
        $this->assertSame([$early->id => 1, $mid->id => 2, $late->id => 3], $pos);
    }

    public function test_a_failed_attempt_never_counts_and_the_first_pass_is_used()
    {
        $s = $this->student(20, '2026-12-05 10:00:00');
        ExamAttempt::create(['exam_id' => $this->exam->id, 'user_id' => 20, 'status' => 'passed', 'started_at' => '2026-12-30 10:00:00', 'submitted_at' => '2026-12-30 10:20:00']);
        $other = $this->student(21, '2026-12-06 10:00:00');

        $this->assertSame([$s->id => 1, $other->id => 2], (new AvailabilityQueue())->positions());
    }

    public function test_a_student_with_an_instructor_or_a_session_is_no_longer_waiting()
    {
        $a = $this->student(30, '2026-12-01 10:00:00');
        $b = $this->student(31, '2026-12-02 10:00:00');
        $c = $this->student(32, '2026-12-03 10:00:00');
        DB::table('instructor_student_assignments')->insert(['instructor_id' => 1, 'student_id' => $a->id]);
        TrainingSession::create(['student_id' => $b->id, 'instructor_id' => 1, 'scheduled_time' => '2027-01-05 19:00:00']);

        $this->assertSame([$c->id => 1], (new AvailabilityQueue())->positions());
    }

    public function test_a_cancelled_session_puts_the_block_back_and_the_student_back_in_the_list()
    {
        $s = $this->student(40, '2026-12-01 10:00:00');
        $session = TrainingSession::create(['student_id' => $s->id, 'instructor_id' => 1, 'scheduled_time' => '2027-01-05 19:00:00']);
        $slot = StudentAvailabilitySlot::create(['student_id' => $s->id, 'starts_at' => '2027-01-05 18:00:00', 'ends_at' => '2027-01-05 21:00:00', 'training_session_id' => $session->id]);

        $this->assertTrue($slot->fresh()->isPickedUp());
        $this->assertSame([], (new AvailabilityQueue())->positions());

        $session->delete(); // cancelling soft-deletes the session
        $this->assertFalse($slot->fresh()->isPickedUp());
        $this->assertSame([$s->id => 1], (new AvailabilityQueue())->positions());
    }

    public function test_has_passed()
    {
        $p = $this->student(50, '2026-12-01 10:00:00');
        $n = $this->student(51, null);
        $q = new AvailabilityQueue();
        $this->assertTrue($q->hasPassed($p->id));
        $this->assertFalse($q->hasPassed($n->id));
    }

    public function test_no_exam_set_up_means_nobody_is_waiting()
    {
        Exam::query()->delete();
        $this->student(60, '2026-12-01 10:00:00');
        $this->assertSame([], (new AvailabilityQueue())->positions());
    }
}
