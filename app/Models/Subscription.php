<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'sub_id',
        'user_id',
        'status',
        'is_trial',
        'from_date',
        'to_date',
    ];

    protected $casts = [
        'is_trial' => 'boolean',
        'from_date' => 'date',
        'to_date' => 'date',
    ];

    public function plan()
    {
        return $this->belongsTo(SubscriptionDetail::class, 'sub_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
