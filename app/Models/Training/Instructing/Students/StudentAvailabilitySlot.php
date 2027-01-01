<?php

namespace App\Models\Training\Instructing\Students;

use App\Models\Training\Instructing\Records\TrainingSession;
use Illuminate\Database\Eloquent\Model;

/**
 * A block of time in UTC/Zulu when a student can train. Picked up when a training session is scheduled inside it.
 *
 * @property int $id
 * @property int $student_id
 * @property \Illuminate\Support\Carbon $starts_at
 * @property \Illuminate\Support\Carbon $ends_at
 * @property string|null $note
 * @property int|null $training_session_id
 */
class StudentAvailabilitySlot extends Model
{
    protected $fillable = ['student_id', 'starts_at', 'ends_at', 'note', 'training_session_id'];

    protected $dates = ['starts_at', 'ends_at'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /** The session that picked this slot up (null when open, or when that session was cancelled). */
    public function trainingSession()
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function isPickedUp(): bool
    {
        return $this->trainingSession !== null;
    }
}
