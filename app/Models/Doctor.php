<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'specialization',
        'experience_years',
        'consultation_mode',
        'clinic_address',
        'bio',
        'online_fee',
        'clinic_fee',
        'cliq_alias',
        'license_image',
        'status',
    ];

    protected $casts = [
        'experience_years' => 'integer',
        'online_fee' => 'decimal:2',
        'clinic_fee' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedules()
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function patientLinks()
    {
        return $this->hasMany(DoctorPatient::class);
    }

    public function patients()
    {
        return $this->belongsToMany(Patient::class, 'doctor_patient')
            ->withPivot(['status', 'started_at'])
            ->withTimestamps();
    }

    public function treatmentPlans()
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function reviews()
    {
        return $this->hasMany(DoctorReview::class);
    }

    public function receivedPayments()
    {
        return $this->hasMany(Payment::class);
    }
}