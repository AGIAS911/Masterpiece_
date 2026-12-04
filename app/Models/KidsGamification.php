<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KidsGamification extends Model
{
    use HasFactory;

    protected $table = 'kids_gamification';

    protected $fillable = [
        'patient_id',
        'total_xp',
        'current_level',
        'unlocked_items',
        'ai_avatar_url',
        'ai_avatar_prompt',
        'has_completed_tutorial',
        'game_high_score',
    ];

    protected $casts = [
        'total_xp' => 'integer',
        'current_level' => 'integer',
        'unlocked_items' => 'array',
        'has_completed_tutorial' => 'boolean',
        'game_high_score' => 'integer',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
