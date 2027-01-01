<?php

namespace App\Services;

use App\Http\Controllers\Training\ExamController;
use App\Models\Training\Exams\Exam;
use App\Models\Training\Exams\ExamAttempt;
use App\Models\Training\Instructing\Links\InstructorStudentAssignment;
use App\Models\Training\Instructing\Records\TrainingSession;
use App\Models\Training\Instructing\Students\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * The waiting list: current students who have passed the entrance exam and have no instructor or session yet,
 * longest wait (earliest pass) first.
 */
class AvailabilityQueue
{
    /** student id => when they passed (first pass), for current students only. */
    public function passedAt(): array
    {
        $exam = Exam::where('slug', ExamController::SLUG)->first();
        if (! $exam) {
            return [];
        }
        $passes = ExamAttempt::where('exam_id', $exam->id)->where('status', 'passed')->orderBy('submitted_at')->get(['user_id', 'submitted_at', 'started_at']);
        $byUser = [];
        foreach ($passes as $p) {
            $when = $p->submitted_at ?: $p->started_at;
            if ($when && ! isset($byUser[$p->user_id])) {
                $byUser[$p->user_id] = $when;
            }
        }
        if (! $byUser) {
            return [];
        }
        $out = [];
        foreach (Student::whereCurrent(true)->whereIn('user_id', array_keys($byUser))->get(['id', 'user_id']) as $s) {
            $out[$s->id] = $byUser[$s->user_id];
        }

        return $out;
    }

    /** Has an instructor or a session already? Then they are being trained, not waiting. */
    private function taken(array $studentIds): array
    {
        if (! $studentIds) {
            return [];
        }
        $a = InstructorStudentAssignment::whereIn('student_id', $studentIds)->pluck('student_id')->all();
        $b = TrainingSession::whereIn('student_id', $studentIds)->pluck('student_id')->all();

        return array_flip(array_merge($a, $b));
    }

    /**
     * @return array<int, array{position:int, student_id:int, passed_at:Carbon}> the waiting list in order (keys 0..n)
     */
    public function waiting(): array
    {
        $passed = $this->passedAt();
        $taken = $this->taken(array_keys($passed));
        $rows = [];
        foreach ($passed as $studentId => $when) {
            if (! isset($taken[$studentId])) {
                $rows[] = ['student_id' => $studentId, 'passed_at' => $when];
            }
        }
        $positions = AvailabilityRules::positions($rows);
        $ordered = [];
        foreach ($rows as $r) {
            $ordered[$positions[$r['student_id']] - 1] = $r + ['position' => $positions[$r['student_id']]];
        }
        ksort($ordered);

        return array_values($ordered);
    }

    /** student id => position */
    public function positions(): array
    {
        $out = [];
        foreach ($this->waiting() as $r) {
            $out[$r['student_id']] = $r['position'];
        }

        return $out;
    }

    public function hasPassed(int $studentId): bool
    {
        return isset($this->passedAt()[$studentId]);
    }
}
