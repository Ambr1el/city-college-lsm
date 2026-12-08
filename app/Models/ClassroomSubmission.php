<?php

namespace App\Models;

use Database\Factories\ClassroomSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['classroom_post_id', 'student_id', 'body'])]
class ClassroomSubmission extends Model
{
    /** @use HasFactory<ClassroomSubmissionFactory> */
    use HasFactory;

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
