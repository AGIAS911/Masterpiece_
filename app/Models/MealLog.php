<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MealLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'meal_type',
        'food_name',
        'calories',
        'carbs_grams',
        'sugar_grams',
        'glycemic_index',
        'input_source',
        'image_url',
        'ai_advice',
        'logged_date',
        'logged_time',
        'verification_status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'calories' => 'integer',
        'carbs_grams' => 'float',
        'sugar_grams' => 'float',
        'logged_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function insulinLogs()
    {
        return $this->hasMany(InsulinLog::class);
    }
}
