<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// KERANGKA SEMENTARA dari Peran 2.
class ScheduleAssignment extends Model
{
    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
        ];
    }

    public function location()
    {
        return $this->belongsTo(WorkLocation::class, 'location_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}