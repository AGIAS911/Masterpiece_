<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\Request;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $type = $request->query('type', 'subscriptions');

        $payments = Payment::with(['user', 'subscription.plan', 'appointment', 'doctor.user'])
            ->when($type === 'subscriptions', function ($query) {
                $query->whereNotNull('subscription_id');
            })
            ->when($type === 'appointments', function ($query) {
                $query->whereNotNull('appointment_id');
            })
            ->when($status && in_array($status, ['pending', 'paid', 'failed', 'refunded'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(20);

        return response()->json($payments, 200);
    }

    public function subscriptions(Request $request)
    {
        $status = $request->query('status');

        $subscriptions = Subscription::with(['user', 'plan'])
            ->when($status && in_array($status, ['pending', 'active', 'expired'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(20);

        return response()->json($subscriptions, 200);
    }
}