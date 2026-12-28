<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GlucoseLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'reading_value',
        'measurement_time',
        'logged_date',
        'logged_time',
        'verification_status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'reading_value' => 'integer',
        'logged_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function insulinLogs()
    {
        return $this->hasMany(InsulinLog::class);
    }
}
