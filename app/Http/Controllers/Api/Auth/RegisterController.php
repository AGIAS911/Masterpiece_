<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\WeightLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function registerGuardian(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'password' => Hash::make($validated['password']),
            'primary_role' => 'guardian',
            'is_active' => true,
            'register_date' => now()->toDateString(),
        ]);

        $token = $user->createToken($validated['device_name'] ?? 'guardian-api')->plainTextToken;

        return response()->json([
            'message' => 'Guardian account registered successfully.',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    public function registerPatient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:male,female'],
            'health_condition' => ['required', 'in:diabetes,obesity,both'],
            'diabetes_type' => ['required_if:health_condition,diabetes,both', 'nullable', 'in:type1,type2'],
            'height_cm' => ['nullable', 'numeric', 'min:40', 'max:230'],
            'current_weight' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'target_weight' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'hba1c_latest' => ['nullable', 'numeric', 'min:3', 'max:20'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $age = Carbon::parse($validated['date_of_birth'])->age;

        if ($age < 18) {
            return response()->json([
                'message' => 'Patients under 18 must be registered by a guardian.',
            ], 422);
        }

        $diabetesType = $validated['health_condition'] === 'obesity'
            ? null
            : ($validated['diabetes_type'] ?? null);

        $user = DB::transaction(function () use ($validated, $diabetesType) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
                'password' => Hash::make($validated['password']),
                'primary_role' => 'patient',
                'is_active' => true,
                'register_date' => now()->toDateString(),
            ]);

            $patient = Patient::create([
                'user_id' => $user->id,
                'ui_mode' => 'adult',
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'health_condition' => $validated['health_condition'],
                'diabetes_type' => $diabetesType,
                'height_cm' => $validated['height_cm'] ?? null,
                'current_weight' => $validated['current_weight'] ?? null,
                'target_weight' => $validated['target_weight'] ?? null,
                'hba1c_latest' => $validated['hba1c_latest'] ?? null,
                'insulin_regimen' => 'none',
            ]);

            if (! empty($validated['current_weight'])) {
                WeightLog::create([
                    'patient_id' => $patient->id,
                    'weight' => $validated['current_weight'],
                    'logged_date' => now()->toDateString(),
                ]);
            }

            return $user;
        });

        $user->load('patient');
        $token = $user->createToken($validated['device_name'] ?? 'patient-api')->plainTextToken;

        return response()->json([
            'message' => 'Patient account registered successfully.',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    public function registerDoctor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'specialization' => ['required', 'string', 'max:150'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:70'],
            'consultation_mode' => ['required', 'in:online_only,clinic_only,both'],
            'clinic_address' => ['required_if:consultation_mode,clinic_only,both', 'nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'online_fee' => ['nullable', 'numeric', 'min:0'],
            'clinic_fee' => ['nullable', 'numeric', 'min:0'],
            'cliq_alias' => ['nullable', 'string', 'max:100'],
            'license_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $licensePath = $request->hasFile('license_image')
            ? $request->file('license_image')->store('licenses', 'public')
            : null;

        $user = DB::transaction(function () use ($validated, $licensePath) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone_number' => $validated['phone_number'],
                'password' => Hash::make($validated['password']),
                'primary_role' => 'doctor',
                'is_active' => true,
                'register_date' => now()->toDateString(),
            ]);

            Doctor::create([
                'user_id' => $user->id,
                'specialization' => $validated['specialization'],
                'experience_years' => $validated['experience_years'],
                'consultation_mode' => $validated['consultation_mode'],
                'clinic_address' => $validated['clinic_address'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'online_fee' => $validated['online_fee'] ?? 0,
                'clinic_fee' => $validated['clinic_fee'] ?? 0,
                'cliq_alias' => $validated['cliq_alias'] ?? null,
                'license_image' => $licensePath,
                'status' => 'pending',
            ]);

            return $user;
        });

        $user->load('doctor');
        $token = $user->createToken($validated['device_name'] ?? 'doctor-api')->plainTextToken;

        return response()->json([
            'message' => 'Doctor application submitted and pending admin approval.',
            'token' => $token,
            'user' => $user,
        ], 201);
    }
}