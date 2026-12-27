<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Availability extends Model
{
    protected $table = 'availabilities';

    protected $fillable = [
        'staff_id',
        'date',
        'status',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function scopeAvailableOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('date', $date)->where('status', 'available');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
