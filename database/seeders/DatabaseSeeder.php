<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@tawazun.app'],
            [
                'name' => 'Tawazun Admin',
                'phone_number' => '0790000000',
                'password' => Hash::make('Admin@12345'),
                'primary_role' => 'admin',
                'is_active' => true,
                'register_date' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $plans = [
            [
                'slug' => 'doctor_trial',
                'name' => 'Doctor Free Trial (1 Month)',
                'target_role' => 'doctor',
                'price' => 0,
                'duration' => 30,
                'features' => json_encode([
                    'max_patients' => 5,
                    'ai_brief' => true,
                    'critical_radar' => true,
                    'priority_listing' => false,
                ]),
            ],
            [
                'slug' => 'clinic_start',
                'name' => 'Clinic Start',
                'target_role' => 'doctor',
                'price' => 15,
                'duration' => 30,
                'features' => json_encode([
                    'max_patients' => 30,
                    'ai_brief' => false,
                    'critical_radar' => false,
                    'priority_listing' => false,
                ]),
            ],
            [
                'slug' => 'clinic_pro',
                'name' => 'Clinic Pro',
                'target_role' => 'doctor',
                'price' => 35,
                'duration' => 30,
                'features' => json_encode([
                    'max_patients' => 100,
                    'ai_brief' => true,
                    'critical_radar' => true,
                    'priority_listing' => true,
                ]),
            ],
            [
                'slug' => 'medical_center',
                'name' => 'Medical Center',
                'target_role' => 'doctor',
                'price' => 75,
                'duration' => 30,
                'features' => json_encode([
                    'max_patients' => -1,
                    'ai_brief' => true,
                    'critical_radar' => true,
                    'priority_listing' => true,
                ]),
            ],
            [
                'slug' => 'family_care',
                'name' => 'Family Care',
                'target_role' => 'guardian',
                'price' => 6,
                'duration' => 30,
                'features' => json_encode([
                    'max_children' => 4,
                    'max_daily_ai_meals' => 15,
                    'history_days' => -1,
                    'critical_alerts' => true,
                    'weekly_ai_summary' => true,
                    'pdf_export' => true,
                ]),
            ],
            [
                'slug' => 'adult_pro',
                'name' => 'Adult Pro',
                'target_role' => 'patient',
                'price' => 5,
                'duration' => 30,
                'features' => json_encode([
                    'max_daily_ai_meals' => 15,
                    'history_days' => -1,
                    'ai_pattern_insights' => true,
                    'smart_meal_suggestions' => true,
                    'pdf_export' => true,
                ]),
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('subscriptions_details')->updateOrInsert(
                ['slug' => $plan['slug']],
                array_merge($plan, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
