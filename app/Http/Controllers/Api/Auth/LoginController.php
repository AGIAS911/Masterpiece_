<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if ($user->primary_role === 'patient') {
            return response()->json([
                'message' => 'Kids accounts must sign in using their Hero Login Code.',
            ], 403);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account has been suspended. Please contact support.',
            ], 403);
        }

        $this->loadRoleRelations($user);
        $token = $user->createToken($validated['device_name'] ?? 'api-client')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully.',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function kidLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login_code' => ['required', 'string', 'max:20'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $code = strtoupper(trim($validated['login_code']));

        $patient = Patient::where('login_code', $code)
            ->with(['user', 'gamification'])
            ->first();

        if (! $patient || ! $patient->user) {
            return response()->json([
                'message' => 'Invalid hero code.',
            ], 401);
        }

        if (! $patient->user->is_active) {
            return response()->json([
                'message' => 'This account is currently suspended.',
            ], 403);
        }

        $user = $patient->user;
        $user->load('patient.gamification');

        $token = $user->createToken($validated['device_name'] ?? 'kid-device')->plainTextToken;

        return response()->json([
            'message' => 'Welcome back!',
            'token' => $token,
            'user' => $user,
            'patient' => $user->patient,
            'device_signature' => $patient->deviceSignature(),
            'needs_pin_setup' => ! $patient->has_pin,
        ]);
    }

    public function kidPinLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'pin_code' => ['required', 'digits:4'],
            'device_signature' => ['required', 'string', 'size:64'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $patient = Patient::with(['user', 'gamification'])->find($validated['patient_id']);

        if (! $patient || ! $patient->user) {
            return response()->json(['message' => 'Hero not found.'], 404);
        }

        if (! hash_equals($patient->deviceSignature(), $validated['device_signature'])) {
            return response()->json([
                'message' => 'This hero code was refreshed by your parent. Please enter the new Hero Code.',
                'code_expired' => true,
            ], 401);
        }

        if (! $patient->user->is_active) {
            return response()->json(['message' => 'This account is currently suspended.'], 403);
        }

        if (! $patient->has_pin || ! Hash::check($validated['pin_code'], $patient->pin_code)) {
            return response()->json([
                'message' => 'Wrong PIN! Try again.',
            ], 401);
        }

        $user = $patient->user;
        $user->load('patient.gamification');

        $token = $user->createToken($validated['device_name'] ?? 'kid-device')->plainTextToken;

        return response()->json([
            'message' => 'Welcome back, Hero!',
            'token' => $token,
            'user' => $user,
            'patient' => $user->patient,
            'device_signature' => $patient->deviceSignature(),
        ]);
    }

    public function setKidPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pin_code' => ['required', 'digits:4'],
        ]);

        $patient = $request->user()->patient;

        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $patient->update([
            'pin_code' => Hash::make($validated['pin_code']),
        ]);

        return response()->json([
            'message' => 'Secret PIN saved!',
            'has_pin' => true,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->loadRoleRelations($user);

        return response()->json([
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    private function loadRoleRelations(User $user): void
    {
        $relations = ['activeSubscription.plan'];

        if ($user->primary_role === 'patient') {
            $relations[] = 'patient.gamification';
        } elseif ($user->primary_role === 'doctor') {
            $relations[] = 'doctor';
        } elseif ($user->primary_role === 'guardian') {
            $relations[] = 'dependents.gamification';
        }

        $user->load($relations);
    }
}
