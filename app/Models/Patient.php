<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ui_mode',
        'guardian_id',
        'guardian_relationship',
        'emergency_contact',
        'login_code',
        'pin_code', 
        'date_of_birth',
        'gender',
        'health_condition',
        'diabetes_type',
        'height_cm',
        'current_weight',
        'target_weight',
        'hba1c_latest',
        'daily_calorie_goal',
        'daily_carb_goal',
        'insulin_regimen',
        'insulin_timing',
        'insulin_carb_ratio',
        'insulin_sensitivity_factor',
        'target_glucose',
        'basal_dose_units',
        'basal_time',
    ];

    protected $hidden = [
        'pin_code',
    ];

    protected $appends = [
        'has_pin',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'height_cm' => 'float',
        'current_weight' => 'float',
        'target_weight' => 'float',
        'hba1c_latest' => 'float',
        'daily_calorie_goal' => 'integer',
        'daily_carb_goal' => 'integer',
        'insulin_carb_ratio' => 'float',
        'insulin_sensitivity_factor' => 'float',
        'target_glucose' => 'integer',
        'basal_dose_units' => 'float',
    ];

    public function getHasPinAttribute(): bool
    {
        return ! empty($this->attributes['pin_code']);
    }

    public function deviceSignature(): string
    {
        return hash_hmac('sha256', $this->id . '|' . $this->login_code, (string) config('app.key'));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function guardian()
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function gamification()
    {
        return $this->hasOne(KidsGamification::class);
    }

    public function xpTransactions()
    {
        return $this->hasMany(XpTransaction::class);
    }

    public function doctorLinks()
    {
        return $this->hasMany(DoctorPatient::class);
    }

    public function doctors()
    {
        return $this->belongsToMany(Doctor::class, 'doctor_patient')
            ->withPivot(['status', 'started_at'])
            ->withTimestamps();
    }

    public function treatmentPlans()
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    public function activeTreatmentPlan()
    {
        return $this->hasOne(TreatmentPlan::class)->where('is_active', true)->latestOfMany();
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function reviews()
    {
        return $this->hasMany(DoctorReview::class);
    }

    public function glucoseLogs()
    {
        return $this->hasMany(GlucoseLog::class);
    }

    public function mealLogs()
    {
        return $this->hasMany(MealLog::class);
    }

    public function weightLogs()
    {
        return $this->hasMany(WeightLog::class);
    }

    public function insulinLogs()
    {
        return $this->hasMany(InsulinLog::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Patient $patient) {
            $patient->ui_mode = 'kids';

            if (empty($patient->health_condition) || $patient->health_condition === 'obesity') {
                $patient->health_condition = 'diabetes';
            }
        });
    }
}