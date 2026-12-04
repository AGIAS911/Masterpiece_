<?php

namespace App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::where('primary_role', '!=', 'admin')->count(),
            'total_patients' => Patient::count(),
            'kids_count' => Patient::where('ui_mode', 'kids')->count(),
            'adults_count' => Patient::where('ui_mode', 'adult')->count(),
            'guardians_count' => User::where('primary_role', 'guardian')->count(),
            'approved_doctors' => Doctor::where('status', 'approved')->count(),
            'pending_doctors' => Doctor::where('status', 'pending')->count(),
            'active_subscriptions' => Subscription::where('status', 'active')
                ->whereDate('to_date', '>=', now()->toDateString())
                ->count(),
            'platform_revenue' => (float) Payment::whereNotNull('subscription_id')
                ->where('status', 'paid')
                ->sum('amount'),
            'total_appointments' => Appointment::count(),
        ];

        $pendingDoctors = Doctor::with('user')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recentPayments = Payment::with(['user', 'subscription.plan'])
            ->whereNotNull('subscription_id')
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'stats' => $stats,
            'pending_doctors' => $pendingDoctors,
            'recent_payments' => $recentPayments,
        ], 200);
    }
}