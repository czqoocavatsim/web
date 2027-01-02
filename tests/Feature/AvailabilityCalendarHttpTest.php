<?php

namespace Tests\Feature;

use App\Http\Controllers\Training\ExamController;
use App\Models\Training\Exams\Exam;
use App\Models\Training\Exams\ExamAttempt;
use App\Models\Training\Instructing\Instructors\Instructor;
use App\Models\Training\Instructing\Records\TrainingSession;
use App\Models\Training\Instructing\Students\Student;
use App\Models\Training\Instructing\Students\StudentAvailabilitySlot;
use App\Models\Users\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** A user whose roles are set by the test (so no role tables are needed). */
class CalendarTestUser extends User
{
    protected $table = 'users';

    public $staffRole = false;

    public function hasAnyRole(...$roles): bool
    {
        return $this->staffRole;
    }

    public function getForeignKey()
    {
        return 'user_id';
    }
}

/** The calendar's JSON, add, remove and pick-up, end to end on an in-memory database. Roles are checked by the route middleware, which is switched off here. */
class AvailabilityCalendarHttpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function ($t) {
            $t->unsignedBigInteger('id')->primary(); $t->string('fname'); $t->string('lname'); $t->unsignedTinyInteger('display_last_name')->default(1);
            $t->string('discord_user_id')->nullable(); $t->timestamps();
        });
        Schema::create('exams', function ($t) { $t->increments('id'); $t->string('slug'); $t->timestamps(); });
        Schema::create('exam_attempts', function ($t) {
            $t->increments('id'); $t->unsignedInteger('exam_id'); $t->unsignedInteger('user_id'); $t->string('status');
            $t->dateTime('started_at'); $t->dateTime('submitted_at')->nullable(); $t->timestamps();
        });
        Schema::create('students', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->boolean('current')->default(true); $t->timestamps(); });
        Schema::create('instructors', function ($t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->boolean('current')->default(true); $t->timestamps(); });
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
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 17, 0, 0, 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function person(int $id, string $name, bool $staff = false): CalendarTestUser
    {
        DB::table('users')->insert(['id' => $id, 'fname' => $name, 'lname' => 'Test', 'display_last_name' => 1]);
        $u = CalendarTestUser::find($id);
        $u->staffRole = $staff;

        return $u;
    }

    private function studentUser(int $id, string $name, ?string $passedAt): array
    {
        $u = $this->person($id, $name);
        $s = Student::create(['user_id' => $id, 'current' => true]);
        if ($passedAt) {
            ExamAttempt::create(['exam_id' => $this->exam->id, 'user_id' => $id, 'status' => 'passed', 'started_at' => $passedAt, 'submitted_at' => $passedAt]);
        }

        return [$u, $s];
    }

    private function instructorUser(int $id, string $name): array
    {
        $u = $this->person($id, $name, true);
        $i = Instructor::create(['user_id' => $id, 'current' => true]);

        return [$u, $i];
    }

    private function slot(Student $s, string $from, string $to, ?string $note = null): StudentAvailabilitySlot
    {
        return StudentAvailabilitySlot::create(['student_id' => $s->id, 'starts_at' => $from, 'ends_at' => $to, 'note' => $note]);
    }

    /** The error page itself needs the whole site's tables, so look at the exception instead. */
    private function assertRefused(int $code, callable $call): void
    {
        $this->withoutExceptionHandling();
        try {
            $call();
            $this->fail('Expected the request to be refused with '.$code);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame($code, $e->getStatusCode());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $this->assertSame(404, $code);
        }
        $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class);
    }

    private const RANGE = ['start' => '2027-01-01T00:00:00Z', 'end' => '2027-01-15T00:00:00Z'];

    public function test_a_student_sees_only_their_own_blocks_in_zulu()
    {
        [$u1, $s1] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        [, $s2] = $this->studentUser(102, 'Bob', '2026-12-02 10:00:00');
        $this->slot($s1, '2027-01-02 19:00:00', '2027-01-02 21:00:00', 'late is fine');
        $this->slot($s2, '2027-01-02 19:00:00', '2027-01-02 21:00:00');

        $json = $this->actingAs($u1)->getJson(route('training.availability-calendar.events', self::RANGE))->assertOk()->json();

        $this->assertCount(1, $json);
        $this->assertSame('Available', $json[0]['title']);
        $this->assertSame('2027-01-02T19:00:00Z', $json[0]['start']);
        $this->assertSame('late is fine', $json[0]['extendedProps']['note']);
        $this->assertNull($json[0]['extendedProps']['student']);
        $this->assertNull($json[0]['extendedProps']['pickUrl']);
    }

    public function test_an_instructor_sees_waiting_students_in_order_and_not_the_ones_already_taken()
    {
        [$inst] = $this->instructorUser(900, 'Ivy');
        [, $late] = $this->studentUser(101, 'Alice', '2026-12-20 10:00:00');
        [, $early] = $this->studentUser(102, 'Bob', '2026-12-02 10:00:00');
        [, $taken] = $this->studentUser(103, 'Cara', '2026-12-03 10:00:00');
        DB::table('instructor_student_assignments')->insert(['instructor_id' => 1, 'student_id' => $taken->id]);
        $this->slot($late, '2027-01-02 19:00:00', '2027-01-02 21:00:00');
        $this->slot($early, '2027-01-03 19:00:00', '2027-01-03 21:00:00');
        $this->slot($taken, '2027-01-04 19:00:00', '2027-01-04 21:00:00');

        $json = collect($this->actingAs($inst)->getJson(route('training.availability-calendar.events', self::RANGE))->assertOk()->json())->sortBy('start')->values();

        $this->assertCount(2, $json);
        $this->assertSame('#2 Alice Test - 101', $json[0]['title']);
        $this->assertSame('#1 Bob Test - 102', $json[1]['title']);
        $this->assertNotNull($json[0]['extendedProps']['pickUrl']);
    }

    public function test_a_student_adds_a_block_in_zulu_and_it_is_stored_as_utc()
    {
        [$u, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');

        $this->actingAs($u)->post(route('training.availability-calendar.store'), ['date' => '2027-01-02', 'from' => '22:00', 'to' => '01:00', 'note' => ' after work '])->assertRedirect(route('training.availability-calendar'));

        $slot = StudentAvailabilitySlot::first();
        $this->assertSame('2027-01-02 22:00:00', $slot->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-03 01:00:00', $slot->ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('after work', $slot->note);
    }

    public function test_bad_overlapping_and_early_blocks_are_refused()
    {
        [$u, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        [$noExam] = $this->studentUser(102, 'Bob', null);
        $this->slot($s, '2027-01-02 19:00:00', '2027-01-02 21:00:00');

        $this->actingAs($u)->post(route('training.availability-calendar.store'), ['date' => '2027-01-02', 'from' => '20:00', 'to' => '22:00'])->assertSessionHas('error');
        $this->actingAs($u)->post(route('training.availability-calendar.store'), ['date' => '2027-01-02', 'from' => '7pm', 'to' => '22:00'])->assertSessionHas('error');
        $this->actingAs($u)->post(route('training.availability-calendar.store'), ['date' => '2026-12-30', 'from' => '19:00', 'to' => '22:00'])->assertSessionHas('error');
        $this->actingAs($noExam)->post(route('training.availability-calendar.store'), ['date' => '2027-01-05', 'from' => '19:00', 'to' => '22:00'])->assertSessionHas('error');
        $this->assertSame(1, StudentAvailabilitySlot::count());
    }

    public function test_a_student_can_remove_their_own_open_block_only()
    {
        [$u1, $s1] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        [, $s2] = $this->studentUser(102, 'Bob', '2026-12-02 10:00:00');
        $mine = $this->slot($s1, '2027-01-02 19:00:00', '2027-01-02 21:00:00');
        $theirs = $this->slot($s2, '2027-01-02 19:00:00', '2027-01-02 21:00:00');

        $this->assertRefused(404, fn () => $this->actingAs($u1)->post(route('training.availability-calendar.delete', $theirs->id)));
        $this->actingAs($u1)->post(route('training.availability-calendar.delete', $mine->id))->assertRedirect();
        $this->assertNull(StudentAvailabilitySlot::find($mine->id));
        $this->assertNotNull(StudentAvailabilitySlot::find($theirs->id));
    }

    public function test_an_instructor_picks_up_a_block_and_the_student_leaves_the_list()
    {
        [$inst, $i] = $this->instructorUser(900, 'Ivy');
        [, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        $slot = $this->slot($s, '2027-01-02 19:00:00', '2027-01-02 23:00:00');

        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '20:00'])->assertRedirect();

        $session = TrainingSession::first();
        $this->assertNotNull($session);
        $this->assertSame($s->id, (int) $session->student_id);
        $this->assertSame($i->id, (int) $session->instructor_id);
        $this->assertSame('2027-01-02 20:00:00', $session->scheduled_time->format('Y-m-d H:i:s'));
        $this->assertSame($session->id, (int) $slot->fresh()->training_session_id);
        $this->assertTrue($slot->fresh()->isPickedUp());
    }

    public function test_a_block_can_only_be_picked_up_once_and_only_inside_its_times()
    {
        [$inst] = $this->instructorUser(900, 'Ivy');
        [$inst2] = $this->instructorUser(901, 'Jon');
        [, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        $slot = $this->slot($s, '2027-01-02 19:00:00', '2027-01-02 23:00:00');

        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '23:00'])->assertSessionHas('error');
        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '22:45'])->assertSessionHas('error');
        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '18:59'])->assertSessionHas('error');
        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => 'soon'])->assertSessionHas('error');
        $this->assertSame(0, TrainingSession::count());

        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '19:00'])->assertSessionHasNoErrors();
        $this->actingAs($inst2)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '19:30'])->assertSessionHas('error');
        $this->assertSame(1, TrainingSession::count());
    }

    public function test_an_instructor_picks_a_start_and_end_inside_the_block()
    {
        [$inst] = $this->instructorUser(900, 'Ivy');
        [, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        $slot = $this->slot($s, '2027-01-02 09:00:00', '2027-01-02 14:00:00');

        $json = $this->actingAs($inst)->getJson(route('training.availability-calendar.events', self::RANGE))->json();
        $this->assertSame('14:00', $json[0]['extendedProps']['endTime']);
        $this->assertSame(120, $json[0]['extendedProps']['sessionMinutes']);

        $pick = fn ($data) => $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), $data);
        $pick(['start_time' => '10:00', 'end_time' => '15:00'])->assertSessionHas('error');   // ends after the block
        $pick(['start_time' => '08:00', 'end_time' => '10:00'])->assertSessionHas('error');   // starts before it
        $pick(['start_time' => '10:00', 'end_time' => '10:15'])->assertSessionHas('error');   // too short
        $this->assertSame(0, TrainingSession::count());

        $pick(['start_time' => '10:00', 'end_time' => '12:00'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-02 10:00:00', TrainingSession::first()->scheduled_time->format('Y-m-d H:i:s'));
        $this->assertTrue($slot->fresh()->isPickedUp());
    }

    public function test_with_no_end_given_the_session_is_two_hours_but_never_past_the_block()
    {
        [$inst] = $this->instructorUser(900, 'Ivy');
        [, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        $slot = $this->slot($s, '2027-01-02 19:00:00', '2027-01-02 20:30:00');

        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '20:15'])->assertSessionHas('error');   // 15 minutes left is too short
        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '19:00'])->assertSessionHasNoErrors();
        $this->assertSame(1, TrainingSession::count());
    }

    public function test_a_picked_block_cannot_be_removed_by_the_student_and_a_cancelled_session_frees_it()
    {
        [$inst] = $this->instructorUser(900, 'Ivy');
        [$u, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        $slot = $this->slot($s, '2027-01-02 19:00:00', '2027-01-02 21:00:00');
        $this->actingAs($inst)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '19:00']);

        $this->actingAs($u)->post(route('training.availability-calendar.delete', $slot->id))->assertSessionHas('error');
        $this->assertNotNull(StudentAvailabilitySlot::find($slot->id));

        TrainingSession::first()->delete();
        $this->assertFalse($slot->fresh()->isPickedUp());
        $json = $this->actingAs($inst)->getJson(route('training.availability-calendar.events', self::RANGE))->json();
        $this->assertSame('#1 Alice Test - 101', $json[0]['title']);
    }

    public function test_someone_who_is_not_an_instructor_cannot_pick_up()
    {
        [$u, $s] = $this->studentUser(101, 'Alice', '2026-12-01 10:00:00');
        $admin = $this->person(950, 'Adam', true); // staff role but no instructor profile
        $slot = $this->slot($s, '2027-01-02 19:00:00', '2027-01-02 21:00:00');

        $this->assertRefused(403, fn () => $this->actingAs($u)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '19:00']));
        $this->assertRefused(403, fn () => $this->actingAs($admin)->post(route('training.availability-calendar.pick', $slot->id), ['start_time' => '19:00']));
        $this->assertSame(0, TrainingSession::count());
    }

    public function test_the_page_gives_a_student_their_place_and_the_note_and_staff_the_waiting_list()
    {
        [$u, $s] = $this->studentUser(101, 'Alice', '2026-12-20 10:00:00');
        [, $first] = $this->studentUser(102, 'Bob', '2026-12-02 10:00:00');
        [$inst] = $this->instructorUser(900, 'Ivy');
        $this->slot($first, '2027-01-03 19:00:00', '2027-01-03 21:00:00');

        $this->actingAs($u);
        $data = app(\App\Http\Controllers\Training\AvailabilityCalendarController::class)->index(app(\App\Services\AvailabilityQueue::class))->getData();
        $this->assertSame(2, $data['position']);
        $this->assertSame(2, $data['waitingCount']);
        $this->assertTrue($data['passed']);
        $this->assertFalse($data['isStaff']);
        $this->assertSame([], $data['list']);
        $this->assertStringContainsString('time zone', $data['note']);

        $this->actingAs($inst);
        $data = app(\App\Http\Controllers\Training\AvailabilityCalendarController::class)->index(app(\App\Services\AvailabilityQueue::class))->getData();
        $this->assertTrue($data['isStaff']);
        $this->assertTrue($data['canPick']);
        $this->assertSame([1, 2], array_column($data['list'], 'position'));
        $this->assertSame(['Bob Test - 102', 'Alice Test - 101'], array_column($data['list'], 'name'));
        $this->assertSame([1, 0], array_column($data['list'], 'open'));
    }
}
