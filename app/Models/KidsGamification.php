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

    public function getMeta(string $key, mixed $default = null): mixed
    {
        $data = is_array($this->unlocked_items) ? $this->unlocked_items : [];

        if (array_is_list($data)) {
            return $key === 'items' ? $data : $default;
        }

        return $data[$key] ?? $default;
    }

    public function setMeta(string $key, mixed $value): void
    {
        $data = is_array($this->unlocked_items) ? $this->unlocked_items : [];

        if (array_is_list($data)) {
            $data = ['items' => $data];
        }

        $data[$key] = $value;
        $this->update(['unlocked_items' => $data]);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}