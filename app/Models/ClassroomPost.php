<?php

namespace App\Models;

use Database\Factories\ClassroomPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['classroom_id', 'author_id', 'type', 'title', 'body', 'due_on'])]
class ClassroomPost extends Model
{
    /** @use HasFactory<ClassroomPostFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(ClassroomSubmission::class);
    }
}
