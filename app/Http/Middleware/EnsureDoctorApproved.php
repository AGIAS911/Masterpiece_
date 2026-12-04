<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDoctorApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $doctor = $request->user()?->doctor;

        if (! $doctor) {
            return response()->json([
                'message' => 'Doctor profile not found.',
            ], 404);
        }

        if ($doctor->status !== 'approved') {
            return response()->json([
                'message' => 'Your doctor account must be approved by an administrator before performing this action.',
                'doctor_status' => $doctor->status,
            ], 403);
        }

        return $next($request);
    }
}