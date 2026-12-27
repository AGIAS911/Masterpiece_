<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'password',
        'primary_role',
        'is_active',
        'register_date',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'register_date' => 'date',
        'password' => 'hashed',
    ];

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function patient()
    {
        return $this->hasOne(Patient::class);
    }

    public function dependents()
    {
        return $this->hasMany(Patient::class, 'guardian_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }


    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)
            ->whereIn('status', ['active', 'cancelled'])
            ->whereDate('to_date', '>=', now()->toDateString())
            ->latestOfMany('to_date');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function awardedXpTransactions()
    {
        return $this->hasMany(XpTransaction::class, 'awarded_by_user_id');
    }
}
