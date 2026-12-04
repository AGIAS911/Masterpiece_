<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TreatmentPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'patient_id',
        'title',
        'instructions',
        'daily_calorie_goal',
        'daily_carb_goal',
        'insulin_regimen',
        'insulin_timing',
        'insulin_carb_ratio',
        'insulin_sensitivity_factor',
        'target_glucose',
        'basal_dose_units',
        'basal_time',
        'is_active',
    ];

    protected $casts = [
        'daily_calorie_goal' => 'integer',
        'daily_carb_goal' => 'integer',
        'insulin_carb_ratio' => 'float',
        'insulin_sensitivity_factor' => 'float',
        'target_glucose' => 'integer',
        'basal_dose_units' => 'float',
        'is_active' => 'boolean',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
