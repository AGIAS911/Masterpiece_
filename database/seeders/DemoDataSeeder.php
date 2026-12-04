<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorPatient;
use App\Models\DoctorReview;
use App\Models\DoctorSchedule;
use App\Models\GlucoseLog;
use App\Models\InsulinLog;
use App\Models\KidsGamification;
use App\Models\MealLog;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionDetail;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Models\WeightLog;
use App\Models\XpTransaction;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $trialPlan = SubscriptionDetail::where('slug', 'doctor_trial')->firstOrFail();
        $clinicProPlan = SubscriptionDetail::where('slug', 'clinic_pro')->firstOrFail();
        $familyCarePlan = SubscriptionDetail::where('slug', 'family_care')->firstOrFail();
        $adultProPlan = SubscriptionDetail::where('slug', 'adult_pro')->firstOrFail();

        $drRamiUser = User::create([
            'name' => 'Dr. Rami Al-Mansour',
            'email' => 'rami.doctor@tawazun.app',
            'phone_number' => '0791112233',
            'password' => 'Password@123',
            'primary_role' => 'doctor',
            'is_active' => true,
            'register_date' => now()->subDays(45)->toDateString(),
        ]);

        $drRami = Doctor::create([
            'user_id' => $drRamiUser->id,
            'specialization' => 'Pediatric Endocrinology & Diabetes',
            'experience_years' => 11,
            'consultation_mode' => 'both',
            'clinic_address' => 'Al-Abdali Medical Center, Amman',
            'bio' => 'Consultant endocrinologist specializing in Type 1 diabetes and pediatric insulin management.',
            'online_fee' => 25.00,
            'clinic_fee' => 35.00,
            'cliq_alias' => 'DRRAMI',
            'license_image' => null,
            'status' => 'approved',
        ]);

        $drLinaUser = User::create([
            'name' => 'Dr. Lina Haddad',
            'email' => 'lina.doctor@tawazun.app',
            'phone_number' => '0792223344',
            'password' => 'Password@123',
            'primary_role' => 'doctor',
            'is_active' => true,
            'register_date' => now()->subDays(12)->toDateString(),
        ]);

        $drLina = Doctor::create([
            'user_id' => $drLinaUser->id,
            'specialization' => 'Clinical Nutrition & Obesity',
            'experience_years' => 7,
            'consultation_mode' => 'online_only',
            'clinic_address' => null,
            'bio' => 'Clinical nutrition specialist focused on sustainable weight management and metabolic health.',
            'online_fee' => 20.00,
            'clinic_fee' => 0.00,
            'cliq_alias' => 'DRLINA',
            'license_image' => null,
            'status' => 'approved',
        ]);

        $drTariqUser = User::create([
            'name' => 'Dr. Tariq Al-Zoubi',
            'email' => 'tariq.doctor@tawazun.app',
            'phone_number' => '0793334455',
            'password' => 'Password@123',
            'primary_role' => 'doctor',
            'is_active' => true,
            'register_date' => now()->subDays(2)->toDateString(),
        ]);

        Doctor::create([
            'user_id' => $drTariqUser->id,
            'specialization' => 'Internal Medicine & Diabetes',
            'experience_years' => 9,
            'consultation_mode' => 'both',
            'clinic_address' => 'Khalda Medical Plaza, Amman',
            'bio' => 'Specialist in adult Type 2 diabetes and insulin resistance protocols.',
            'online_fee' => 20.00,
            'clinic_fee' => 30.00,
            'cliq_alias' => 'DRTARIQ',
            'license_image' => null,
            'status' => 'pending',
        ]);

        $drSamiUser = User::create([
            'name' => 'Dr. Sami Al-Khatib',
            'email' => 'sami.doctor@tawazun.app',
            'phone_number' => '0794445566',
            'password' => 'Password@123',
            'primary_role' => 'doctor',
            'is_active' => true,
            'register_date' => now()->subDay()->toDateString(),
        ]);

        Doctor::create([
            'user_id' => $drSamiUser->id,
            'specialization' => 'Bariatric & Metabolic Care',
            'experience_years' => 5,
            'consultation_mode' => 'clinic_only',
            'clinic_address' => 'Zarqa New City Clinic',
            'bio' => 'Focused on structured obesity care and lifestyle medicine.',
            'online_fee' => 0.00,
            'clinic_fee' => 25.00,
            'cliq_alias' => 'DRSAMI',
            'license_image' => null,
            'status' => 'pending',
        ]);

        $drNouraUser = User::create([
            'name' => 'Dr. Noura Al-Masri',
            'email' => 'noura.doctor@tawazun.app',
            'phone_number' => '0795556677',
            'password' => 'Password@123',
            'primary_role' => 'doctor',
            'is_active' => true,
            'register_date' => now()->subDays(10)->toDateString(),
        ]);

        Doctor::create([
            'user_id' => $drNouraUser->id,
            'specialization' => 'General Nutrition',
            'experience_years' => 2,
            'consultation_mode' => 'online_only',
            'clinic_address' => null,
            'bio' => 'Incomplete license submission.',
            'online_fee' => 15.00,
            'clinic_fee' => 0.00,
            'cliq_alias' => null,
            'license_image' => null,
            'status' => 'rejected',
        ]);

        DoctorSchedule::create([
            'doctor_id' => $drRami->id,
            'day_of_week' => 0,
            'start_time' => '10:00:00',
            'end_time' => '15:00:00',
            'slot_duration_minutes' => 30,
            'session_type' => 'both',
            'is_active' => true,
        ]);

        DoctorSchedule::create([
            'doctor_id' => $drRami->id,
            'day_of_week' => 2,
            'start_time' => '12:00:00',
            'end_time' => '17:00:00',
            'slot_duration_minutes' => 30,
            'session_type' => 'online_only',
            'is_active' => true,
        ]);

        DoctorSchedule::create([
            'doctor_id' => $drLina->id,
            'day_of_week' => 1,
            'start_time' => '14:00:00',
            'end_time' => '18:00:00',
            'slot_duration_minutes' => 30,
            'session_type' => 'online_only',
            'is_active' => true,
        ]);

        $guardianAhmad = User::create([
            'name' => 'Ahmad Al-Nasser',
            'email' => 'ahmad.guardian@tawazun.app',
            'phone_number' => '0781112233',
            'password' => 'Password@123',
            'primary_role' => 'guardian',
            'is_active' => true,
            'register_date' => now()->subDays(30)->toDateString(),
        ]);

        $guardianMona = User::create([
            'name' => 'Mona Al-Khoury',
            'email' => 'mona.guardian@tawazun.app',
            'phone_number' => '0782223344',
            'password' => 'Password@123',
            'primary_role' => 'guardian',
            'is_active' => true,
            'register_date' => now()->subDays(14)->toDateString(),
        ]);

        $kidOmarUser = User::create([
            'name' => 'Omar Al-Nasser',
            'email' => 'kid.omar99@tawazun.local',
            'phone_number' => null,
            'password' => 'KidPass@123',
            'primary_role' => 'patient',
            'is_active' => true,
            'register_date' => now()->subDays(30)->toDateString(),
        ]);

        $kidOmar = Patient::create([
            'user_id' => $kidOmarUser->id,
            'ui_mode' => 'kids',
            'guardian_id' => $guardianAhmad->id,
            'guardian_relationship' => 'Father',
            'emergency_contact' => '0781112233',
            'login_code' => 'OMAR99',
            'date_of_birth' => now()->subYears(9)->toDateString(),
            'gender' => 'male',
            'health_condition' => 'diabetes',
            'diabetes_type' => 'Type 1',
            'height_cm' => 134,
            'current_weight' => 31.5,
            'target_weight' => 32.0,
            'hba1c_latest' => 6.9,
            'daily_calorie_goal' => 1650,
            'daily_carb_goal' => 180,
            'insulin_regimen' => 'basal_bolus',
            'insulin_timing' => 'before_meal',
            'insulin_carb_ratio' => 15,
            'insulin_sensitivity_factor' => 50,
            'target_glucose' => 110,
            'basal_dose_units' => 10,
            'basal_time' => '21:00:00',
        ]);

        KidsGamification::create([
            'patient_id' => $kidOmar->id,
            'total_xp' => 420,
            'current_level' => 4,
            'unlocked_items' => [
                'outfit' => 'blue_cape',
                'pet' => 'pixel_cat',
                'room_theme' => 'space_room',
            ],
            'ai_avatar_url' => null,
            'ai_avatar_prompt' => 'Cheerful 9 year old cartoon hero wearing a blue cape',
            'has_completed_tutorial' => true,
            'game_high_score' => 860,
        ]);

        $kidSalmaUser = User::create([
            'name' => 'Salma Al-Nasser',
            'email' => 'kid.salm77@tawazun.local',
            'phone_number' => null,
            'password' => 'KidPass@123',
            'primary_role' => 'patient',
            'is_active' => true,
            'register_date' => now()->subDays(25)->toDateString(),
        ]);

        $kidSalma = Patient::create([
            'user_id' => $kidSalmaUser->id,
            'ui_mode' => 'kids',
            'guardian_id' => $guardianAhmad->id,
            'guardian_relationship' => 'Father',
            'emergency_contact' => '0781112233',
            'login_code' => 'SALM77',
            'date_of_birth' => now()->subYears(7)->toDateString(),
            'gender' => 'female',
            'health_condition' => 'diabetes',
            'diabetes_type' => 'Type 1',
            'height_cm' => 121,
            'current_weight' => 24.0,
            'target_weight' => 25.0,
            'hba1c_latest' => 7.2,
            'daily_calorie_goal' => 1450,
            'daily_carb_goal' => 155,
            'insulin_regimen' => 'none',
            'insulin_timing' => 'before_meal',
        ]);

        KidsGamification::create([
            'patient_id' => $kidSalma->id,
            'total_xp' => 150,
            'current_level' => 2,
            'unlocked_items' => [
                'outfit' => 'star_jacket',
                'pet' => 'bunny',
            ],
            'ai_avatar_url' => null,
            'ai_avatar_prompt' => null,
            'has_completed_tutorial' => false,
            'game_high_score' => 320,
        ]);

        $kidZaidUser = User::create([
            'name' => 'Zaid Al-Khoury',
            'email' => 'kid.zaid11@tawazun.local',
            'phone_number' => null,
            'password' => 'KidPass@123',
            'primary_role' => 'patient',
            'is_active' => true,
            'register_date' => now()->subDays(14)->toDateString(),
        ]);

        $kidZaid = Patient::create([
            'user_id' => $kidZaidUser->id,
            'ui_mode' => 'kids',
            'guardian_id' => $guardianMona->id,
            'guardian_relationship' => 'Mother',
            'emergency_contact' => '0782223344',
            'login_code' => 'ZAID11',
            'date_of_birth' => now()->subYears(11)->toDateString(),
            'gender' => 'male',
            'health_condition' => 'obesity',
            'diabetes_type' => null,
            'height_cm' => 145,
            'current_weight' => 54.0,
            'target_weight' => 45.0,
            'hba1c_latest' => null,
            'daily_calorie_goal' => 1700,
            'daily_carb_goal' => 190,
            'insulin_regimen' => 'none',
            'insulin_timing' => 'before_meal',
        ]);

        KidsGamification::create([
            'patient_id' => $kidZaid->id,
            'total_xp' => 260,
            'current_level' => 3,
            'unlocked_items' => [
                'outfit' => 'sport_jersey',
            ],
            'ai_avatar_url' => null,
            'ai_avatar_prompt' => null,
            'has_completed_tutorial' => true,
            'game_high_score' => 540,
        ]);

        $adultKhaledUser = User::create([
            'name' => 'Khaled Al-Omari',
            'email' => 'khaled.patient@tawazun.app',
            'phone_number' => '0771112233',
            'password' => 'Password@123',
            'primary_role' => 'patient',
            'is_active' => true,
            'register_date' => now()->subDays(28)->toDateString(),
        ]);

        $adultKhaled = Patient::create([
            'user_id' => $adultKhaledUser->id,
            'ui_mode' => 'adult',
            'guardian_id' => null,
            'emergency_contact' => '0779998877',
            'date_of_birth' => '1991-06-15',
            'gender' => 'male',
            'health_condition' => 'both',
            'diabetes_type' => 'Type 2',
            'height_cm' => 178,
            'current_weight' => 98.5,
            'target_weight' => 84.0,
            'hba1c_latest' => 7.6,
            'daily_calorie_goal' => 2000,
            'daily_carb_goal' => 170,
            'insulin_regimen' => 'basal_only',
            'insulin_timing' => 'before_meal',
            'target_glucose' => 115,
            'basal_dose_units' => 18,
            'basal_time' => '22:00:00',
        ]);

        $adultDinaUser = User::create([
            'name' => 'Dina Al-Salem',
            'email' => 'dina.patient@tawazun.app',
            'phone_number' => '0772223344',
            'password' => 'Password@123',
            'primary_role' => 'patient',
            'is_active' => true,
            'register_date' => now()->subDays(9)->toDateString(),
        ]);

        $adultDina = Patient::create([
            'user_id' => $adultDinaUser->id,
            'ui_mode' => 'adult',
            'guardian_id' => null,
            'emergency_contact' => '0778887766',
            'date_of_birth' => '1996-02-20',
            'gender' => 'female',
            'health_condition' => 'obesity',
            'diabetes_type' => null,
            'height_cm' => 164,
            'current_weight' => 82.0,
            'target_weight' => 65.0,
            'hba1c_latest' => null,
            'daily_calorie_goal' => 1600,
            'daily_carb_goal' => 150,
            'insulin_regimen' => 'none',
            'insulin_timing' => 'before_meal',
        ]);

        $suspendedUser = User::create([
            'name' => 'Youssef Al-Harbi',
            'email' => 'youssef.suspended@tawazun.app',
            'phone_number' => '0773334455',
            'password' => 'Password@123',
            'primary_role' => 'patient',
            'is_active' => false,
            'register_date' => now()->subDays(40)->toDateString(),
        ]);

        Patient::create([
            'user_id' => $suspendedUser->id,
            'ui_mode' => 'adult',
            'guardian_id' => null,
            'date_of_birth' => '1988-11-04',
            'gender' => 'male',
            'health_condition' => 'diabetes',
            'diabetes_type' => 'Type 2',
            'height_cm' => 175,
            'current_weight' => 89.0,
            'target_weight' => 80.0,
            'insulin_regimen' => 'none',
            'insulin_timing' => 'before_meal',
        ]);

        DoctorPatient::create([
            'doctor_id' => $drRami->id,
            'patient_id' => $kidOmar->id,
            'status' => 'active',
            'started_at' => now()->subDays(25),
        ]);

        DoctorPatient::create([
            'doctor_id' => $drRami->id,
            'patient_id' => $adultKhaled->id,
            'status' => 'active',
            'started_at' => now()->subDays(20),
        ]);

        DoctorPatient::create([
            'doctor_id' => $drLina->id,
            'patient_id' => $adultDina->id,
            'status' => 'active',
            'started_at' => now()->subDays(7),
        ]);

        TreatmentPlan::create([
            'doctor_id' => $drRami->id,
            'patient_id' => $kidOmar->id,
            'title' => 'School Days Basal-Bolus Plan',
            'instructions' => 'Measure glucose before each main meal. Inject rapid insulin 15 minutes before eating.',
            'daily_calorie_goal' => 1650,
            'daily_carb_goal' => 180,
            'insulin_regimen' => 'basal_bolus',
            'insulin_timing' => 'before_meal',
            'insulin_carb_ratio' => 15,
            'insulin_sensitivity_factor' => 50,
            'target_glucose' => 110,
            'basal_dose_units' => 10,
            'basal_time' => '21:00:00',
            'is_active' => true,
        ]);

        TreatmentPlan::create([
            'doctor_id' => $drRami->id,
            'patient_id' => $adultKhaled->id,
            'title' => 'Low-Carb Glycemic Control Plan',
            'instructions' => 'Keep carbs under 170g daily, walk 30 minutes after dinner, and log fasting glucose every morning.',
            'daily_calorie_goal' => 2000,
            'daily_carb_goal' => 170,
            'insulin_regimen' => 'basal_only',
            'insulin_timing' => 'before_meal',
            'target_glucose' => 115,
            'basal_dose_units' => 18,
            'basal_time' => '22:00:00',
            'is_active' => true,
        ]);

        $subRamiExpired = Subscription::create([
            'sub_id' => $trialPlan->id,
            'user_id' => $drRamiUser->id,
            'status' => 'expired',
            'is_trial' => true,
            'from_date' => now()->subDays(45)->toDateString(),
            'to_date' => now()->subDays(15)->toDateString(),
        ]);

        $subRamiActive = Subscription::create([
            'sub_id' => $clinicProPlan->id,
            'user_id' => $drRamiUser->id,
            'status' => 'active',
            'is_trial' => false,
            'from_date' => now()->subDays(14)->toDateString(),
            'to_date' => now()->addDays(16)->toDateString(),
        ]);

        Subscription::create([
            'sub_id' => $trialPlan->id,
            'user_id' => $drLinaUser->id,
            'status' => 'active',
            'is_trial' => true,
            'from_date' => now()->subDays(10)->toDateString(),
            'to_date' => now()->addDays(20)->toDateString(),
        ]);

        $subAhmad = Subscription::create([
            'sub_id' => $familyCarePlan->id,
            'user_id' => $guardianAhmad->id,
            'status' => 'active',
            'is_trial' => false,
            'from_date' => now()->subDays(18)->toDateString(),
            'to_date' => now()->addDays(12)->toDateString(),
        ]);

        $subKhaled = Subscription::create([
            'sub_id' => $adultProPlan->id,
            'user_id' => $adultKhaledUser->id,
            'status' => 'active',
            'is_trial' => false,
            'from_date' => now()->subDays(5)->toDateString(),
            'to_date' => now()->addDays(25)->toDateString(),
        ]);

        $subDinaPending = Subscription::create([
            'sub_id' => $adultProPlan->id,
            'user_id' => $adultDinaUser->id,
            'status' => 'pending',
            'is_trial' => false,
            'from_date' => now()->toDateString(),
            'to_date' => now()->addDays(30)->toDateString(),
        ]);

        Payment::create([
            'user_id' => $drRamiUser->id,
            'subscription_id' => $subRamiActive->id,
            'appointment_id' => null,
            'doctor_id' => null,
            'amount' => 35.00,
            'method' => 'stripe',
            'status' => 'paid',
            'transaction_ref' => 'cs_test_tawazun_sub_1001',
            'receipt_image' => null,
            'paid_at' => now()->subDays(14),
        ]);

        Payment::create([
            'user_id' => $guardianAhmad->id,
            'subscription_id' => $subAhmad->id,
            'appointment_id' => null,
            'doctor_id' => null,
            'amount' => 6.00,
            'method' => 'stripe',
            'status' => 'paid',
            'transaction_ref' => 'cs_test_tawazun_sub_1002',
            'receipt_image' => null,
            'paid_at' => now()->subDays(18),
        ]);

        Payment::create([
            'user_id' => $adultKhaledUser->id,
            'subscription_id' => $subKhaled->id,
            'appointment_id' => null,
            'doctor_id' => null,
            'amount' => 5.00,
            'method' => 'stripe',
            'status' => 'paid',
            'transaction_ref' => 'cs_test_tawazun_sub_1003',
            'receipt_image' => null,
            'paid_at' => now()->subDays(5),
        ]);

        Payment::create([
            'user_id' => $adultDinaUser->id,
            'subscription_id' => $subDinaPending->id,
            'appointment_id' => null,
            'doctor_id' => null,
            'amount' => 5.00,
            'method' => 'stripe',
            'status' => 'failed',
            'transaction_ref' => 'cs_test_tawazun_sub_1004',
            'receipt_image' => null,
            'paid_at' => null,
        ]);

        $apptCompleted = Appointment::create([
            'patient_id' => $kidOmar->id,
            'doctor_id' => $drRami->id,
            'initiated_by' => 'patient',
            'appointment_date' => now()->subDays(10)->toDateString(),
            'appointment_time' => '11:00:00',
            'type' => 'online',
            'meeting_url' => 'https://meet.jit.si/tawazun-demo-1001',
            'status' => 'completed',
            'notes' => 'Monthly insulin ratio follow-up.',
        ]);

        DoctorReview::create([
            'appointment_id' => $apptCompleted->id,
            'doctor_id' => $drRami->id,
            'patient_id' => $kidOmar->id,
            'rating' => 5,
            'comment' => 'Very patient with children and clear with insulin instructions.',
        ]);

        Payment::create([
            'user_id' => $guardianAhmad->id,
            'subscription_id' => null,
            'appointment_id' => $apptCompleted->id,
            'doctor_id' => $drRami->id,
            'amount' => 25.00,
            'method' => 'stripe',
            'status' => 'paid',
            'transaction_ref' => 'cs_test_tawazun_appt_2001',
            'receipt_image' => null,
            'paid_at' => now()->subDays(11),
        ]);

        $apptConfirmed = Appointment::create([
            'patient_id' => $adultKhaled->id,
            'doctor_id' => $drRami->id,
            'initiated_by' => 'patient',
            'appointment_date' => now()->addDays(2)->toDateString(),
            'appointment_time' => '13:30:00',
            'type' => 'online',
            'meeting_url' => 'https://meet.jit.si/tawazun-demo-1002',
            'status' => 'confirmed',
            'notes' => 'Review fasting glucose readings.',
        ]);

        Payment::create([
            'user_id' => $adultKhaledUser->id,
            'subscription_id' => null,
            'appointment_id' => $apptConfirmed->id,
            'doctor_id' => $drRami->id,
            'amount' => 25.00,
            'method' => 'cliq',
            'status' => 'paid',
            'transaction_ref' => null,
            'receipt_image' => null,
            'paid_at' => now()->subDay(),
        ]);

        $apptPending = Appointment::create([
            'patient_id' => $adultDina->id,
            'doctor_id' => $drLina->id,
            'initiated_by' => 'patient',
            'appointment_date' => now()->addDays(4)->toDateString(),
            'appointment_time' => '15:00:00',
            'type' => 'online',
            'meeting_url' => null,
            'status' => 'pending',
            'notes' => 'Initial weight loss nutrition consultation.',
        ]);

        Payment::create([
            'user_id' => $adultDinaUser->id,
            'subscription_id' => null,
            'appointment_id' => $apptPending->id,
            'doctor_id' => $drLina->id,
            'amount' => 20.00,
            'method' => 'cliq',
            'status' => 'pending',
            'transaction_ref' => null,
            'receipt_image' => null,
            'paid_at' => null,
        ]);

        $omarGlucose = GlucoseLog::create([
            'patient_id' => $kidOmar->id,
            'reading_value' => 118,
            'measurement_time' => 'Before Meal',
            'logged_date' => now()->toDateString(),
            'logged_time' => '13:00:00',
        ]);

        $omarMeal = MealLog::create([
            'patient_id' => $kidOmar->id,
            'meal_type' => 'lunch',
            'food_name' => 'Grilled Chicken with Rice and Salad',
            'calories' => 520,
            'carbs_grams' => 45,
            'sugar_grams' => 4,
            'glycemic_index' => 'Medium',
            'input_source' => 'image',
            'image_url' => null,
            'ai_advice' => 'Balanced plate with steady energy for school afternoon.',
            'logged_date' => now()->toDateString(),
            'logged_time' => '13:15:00',
        ]);

        InsulinLog::create([
            'patient_id' => $kidOmar->id,
            'meal_log_id' => $omarMeal->id,
            'glucose_log_id' => $omarGlucose->id,
            'insulin_type' => 'rapid',
            'units' => 3.0,
            'logged_date' => now()->toDateString(),
            'logged_time' => '13:05:00',
            'notes' => 'Pre-lunch bolus dose',
        ]);

        WeightLog::create([
            'patient_id' => $kidOmar->id,
            'weight' => 31.5,
            'logged_date' => now()->toDateString(),
        ]);

        WeightLog::create([
            'patient_id' => $adultKhaled->id,
            'weight' => 98.5,
            'logged_date' => now()->toDateString(),
        ]);

        XpTransaction::create([
            'patient_id' => $kidOmar->id,
            'awarded_by_user_id' => null,
            'source_type' => 'glucose_log',
            'source_id' => $omarGlucose->id,
            'points' => 20,
            'message' => null,
            'is_claimed' => true,
        ]);

        XpTransaction::create([
            'patient_id' => $kidOmar->id,
            'awarded_by_user_id' => $drRamiUser->id,
            'source_type' => 'doctor_bonus',
            'source_id' => null,
            'points' => 100,
            'message' => 'Awesome logging streak this week, Omar!',
            'is_claimed' => false,
        ]);
    }
}