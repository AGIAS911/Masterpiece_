<?php

namespace App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->query('role');
        $search = $request->query('search');

        $users = User::where('primary_role', '!=', 'admin')
            ->when($role && in_array($role, ['patient', 'doctor', 'guardian'], true), function ($query) use ($role) {
                $query->where('primary_role', $role);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20);

        return response()->json($users, 200);
    }

    public function show(User $user)
    {
        $user->load([
            'doctor',
            'patient.gamification',
            'dependents',
            'activeSubscription.plan',
        ]);

        return response()->json([
            'user' => $user,
        ], 200);
    }

    public function toggleStatus(User $user)
    {
        if ($user->primary_role === 'admin') {
            return response()->json([
                'message' => 'Admin account status cannot be modified.',
            ], 403);
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => $user->is_active
                ? 'User reactivated successfully.'
                : 'User suspended successfully.',
            'user' => $user,
        ], 200);
    }
}