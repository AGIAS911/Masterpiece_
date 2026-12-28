<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DoctorCareSubscription extends Model
{
    protected $fillable = [
        'guardian_id',
        'doctor_id',
        'status',
        'children_count',
        'unit_monthly_fee',
        'subtotal_amount',
        'discount_amount',
        'final_amount',
        'guardian_note',
        'doctor_note',
        'reviewed_at',
        'starts_at',
        'ends_at',
        'cancelled_at',
        'stripe_session_id',
    ];

    protected $casts = [
        'unit_monthly_fee' => 'float',
        'subtotal_amount' => 'float',
        'discount_amount' => 'float',
        'final_amount' => 'float',
        'reviewed_at' => 'datetime',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(
            Patient::class,
            'doctor_care_subscription_patients',
            'care_subscription_id',
            'patient_id'
        )->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'care_subscription_id');
    }
}