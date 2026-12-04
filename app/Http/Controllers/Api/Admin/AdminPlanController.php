<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionDetail;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPlanController extends Controller
{
    public function index()
    {
        $plans = SubscriptionDetail::withCount([
            'subscriptions as active_subscribers_count' => function ($query) {
                $query->where('status', 'active')
                    ->whereDate('to_date', '>=', now()->toDateString());
            },
        ])->orderBy('target_role')->orderBy('price')->get();

        return response()->json([
            'plans' => $plans,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:50', 'unique:subscriptions_details,slug'],
            'name' => ['required', 'string', 'max:255'],
            'target_role' => ['required', Rule::in(['doctor', 'guardian', 'patient'])],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'integer', 'min:1'],
            'features' => ['required', 'array'],
        ]);

        $plan = SubscriptionDetail::create([
            'slug' => $validated['slug'],
            'name' => $validated['name'],
            'target_role' => $validated['target_role'],
            'price' => $validated['price'],
            'duration' => $validated['duration'],
            'features' => $validated['features'],
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Subscription plan created successfully.',
            'plan' => $plan,
        ], 201);
    }

    public function update(Request $request, SubscriptionDetail $plan)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'integer', 'min:1'],
            'features' => ['required', 'array'],
        ]);

        $plan->update([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'duration' => $validated['duration'],
            'features' => $validated['features'],
        ]);

        return response()->json([
            'message' => 'Subscription plan updated successfully.',
            'plan' => $plan->fresh(),
        ], 200);
    }

    public function toggleStatus(SubscriptionDetail $plan)
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return response()->json([
            'message' => 'Plan availability updated.',
            'plan' => $plan->fresh(),
        ], 200);
    }
}