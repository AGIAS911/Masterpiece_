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
                'message' => 'Invalid login code.',
            ], 401);
        }

        if (! $patient->user->is_active) {
            return response()->json([
                'message' => 'This account is currently suspended.',
            ], 403);
        }

        $token = $patient->user->createToken($validated['device_name'] ?? 'kid-device')->plainTextToken;

        return response()->json([
            'message' => 'Welcome back!',
            'token' => $token,
            'user' => $patient->user,
            'patient' => $patient,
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