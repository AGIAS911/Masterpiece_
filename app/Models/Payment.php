<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subscription_id',
        'appointment_id',
        'care_subscription_id',
        'doctor_id',
        'amount',
        'method',
        'status',
        'transaction_ref',
        'receipt_image',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function careSubscription()
    {
        return $this->belongsTo(DoctorCareSubscription::class, 'care_subscription_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }
}