<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsulinLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'meal_log_id',
        'glucose_log_id',
        'insulin_type',
        'units',
        'logged_date',
        'logged_time',
        'notes',
        'verification_status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'units' => 'float',
        'logged_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function mealLog()
    {
        return $this->belongsTo(MealLog::class);
    }

    public function glucoseLog()
    {
        return $this->belongsTo(GlucoseLog::class);
    }
}
