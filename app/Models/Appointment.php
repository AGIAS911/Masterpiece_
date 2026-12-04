<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'initiated_by',
        'appointment_date',
        'appointment_time',
        'type',
        'meeting_url',
        'status',
        'notes',
    ];

    protected $casts = [
        'appointment_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function review()
    {
        return $this->hasOne(DoctorReview::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
