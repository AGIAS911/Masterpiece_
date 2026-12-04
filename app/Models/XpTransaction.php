<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class XpTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'awarded_by_user_id',
        'source_type',
        'source_id',
        'points',
        'message',
        'is_claimed',
    ];

    protected $casts = [
        'points' => 'integer',
        'is_claimed' => 'boolean',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function awardedBy()
    {
        return $this->belongsTo(User::class, 'awarded_by_user_id');
    }
}
