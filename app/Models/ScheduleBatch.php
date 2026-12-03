<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleBatch extends Model
{
    protected $fillable = [
        'title',
        'schedule_date',
        'start_date',
        'end_date',
        'status',
        'created_by',
        'generated_by',
        'required_count',
        'created_count',
        'shortage_count',
        'notes',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ScheduleAssignment::class, 'batch_id');
    }
}
