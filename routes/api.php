<?php

use App\Http\Controllers\Api\Admin\AdminAuthController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminDoctorController;
use App\Http\Controllers\Api\Admin\AdminPaymentController;
use App\Http\Controllers\Api\Admin\AdminPlanController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Doctor\DoctorAppointmentController;
use App\Http\Controllers\Api\Doctor\DoctorCareSubscriptionController;
use App\Http\Controllers\Api\Doctor\DoctorPatientController;
use App\Http\Controllers\Api\Doctor\DoctorProfileController;
use App\Http\Controllers\Api\Doctor\DoctorScheduleController;
use App\Http\Controllers\Api\Guardian\GuardianCareSubscriptionController;
use App\Http\Controllers\Api\Guardian\GuardianDependentController;
use App\Http\Controllers\Api\Guardian\GuardianMonitoringController;
use App\Http\Controllers\Api\Guardian\GuardianVerificationController;
use App\Http\Controllers\Api\Patient\KidsGamificationController;
use App\Http\Controllers\Api\Patient\PatientLogController;
use App\Http\Controllers\Api\PublicDoctorController;
use App\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register/guardian', [RegisterController::class, 'registerGuardian']);
    Route::post('/register/doctor', [RegisterController::class, 'registerDoctor']);
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/kid-login', [LoginController::class, 'kidLogin']);
    Route::post('/kid-pin-login', [LoginController::class, 'kidPinLogin'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [LoginController::class, 'me']);
        Route::post('/logout', [LoginController::class, 'logout']);
    });
});

Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);

        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        Route::get('/doctors', [AdminDoctorController::class, 'index']);
        Route::get('/doctors/{doctor}', [AdminDoctorController::class, 'show']);

        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{user}', [AdminUserController::class, 'show']);
        Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus']);

        Route::get('/plans', [AdminPlanController::class, 'index']);
        Route::post('/plans', [AdminPlanController::class, 'store']);
        Route::put('/plans/{plan}', [AdminPlanController::class, 'update']);
        Route::patch('/plans/{plan}/toggle-status', [AdminPlanController::class, 'toggleStatus']);

        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::get('/subscriptions', [AdminPaymentController::class, 'subscriptions']);
    });
});

Route::prefix('guardian')
    ->middleware(['auth:sanctum', 'role:guardian'])
    ->group(function () {
        Route::get('/dependents', [GuardianDependentController::class, 'index']);
        Route::post('/dependents', [GuardianDependentController::class, 'store']);
        Route::get('/dependents/{patient}', [GuardianDependentController::class, 'show']);
        Route::put('/dependents/{patient}', [GuardianDependentController::class, 'update']);
        Route::post('/dependents/{patient}/regenerate-code', [GuardianDependentController::class, 'regenerateCode']);

        Route::get('/dependents/{patient}/overview', [GuardianMonitoringController::class, 'overview']);
        Route::get('/dependents/{patient}/logs', [GuardianMonitoringController::class, 'logs']);
        Route::post('/dependents/{patient}/deduct-xp', [GuardianMonitoringController::class, 'deductXp']);

        Route::get('/verifications/pending', [GuardianVerificationController::class, 'pending']);
        Route::post('/verifications/{type}/{id}', [GuardianVerificationController::class, 'verify']);

        Route::get('/care-subscriptions', [GuardianCareSubscriptionController::class, 'index']);
        Route::post('/care-subscriptions', [GuardianCareSubscriptionController::class, 'store']);
        Route::post('/care-subscriptions/stripe/verify', [GuardianCareSubscriptionController::class, 'verifyStripeSession']);
        Route::post('/care-subscriptions/{careSubscription}/stripe/checkout', [GuardianCareSubscriptionController::class, 'createStripeCheckout']);
        Route::post('/care-subscriptions/{careSubscription}/cancel', [GuardianCareSubscriptionController::class, 'cancel']);
    });

Route::prefix('doctor')
    ->middleware(['auth:sanctum', 'role:doctor'])
    ->group(function () {
        Route::get('/profile', [DoctorProfileController::class, 'show']);
        Route::put('/profile', [DoctorProfileController::class, 'update']);

        Route::middleware('doctor.approved')->group(function () {
            Route::get('/care-requests', [DoctorCareSubscriptionController::class, 'index']);
            Route::get('/care-requests/{careSubscription}/preview', [DoctorCareSubscriptionController::class, 'preview']);
            Route::post('/care-requests/{careSubscription}/review', [DoctorCareSubscriptionController::class, 'review']);

            Route::get('/schedules', [DoctorScheduleController::class, 'index']);
            Route::post('/schedules', [DoctorScheduleController::class, 'store']);
            Route::put('/schedules/{schedule}', [DoctorScheduleController::class, 'update']);
            Route::delete('/schedules/{schedule}', [DoctorScheduleController::class, 'destroy']);

            Route::get('/patients', [DoctorPatientController::class, 'index']);
            Route::post('/patients', [DoctorPatientController::class, 'attach']);
            Route::get('/patients/{patient}', [DoctorPatientController::class, 'show']);
            Route::put('/patients/{patient}/clinical-profile', [DoctorPatientController::class, 'updateClinicalProfile']);
            Route::patch('/patients/{patient}/end-care', [DoctorPatientController::class, 'endCare']);
            Route::post('/patients/{patient}/treatment-plans', [DoctorPatientController::class, 'storeTreatmentPlan']);
            Route::post('/patients/{patient}/bonus', [DoctorPatientController::class, 'awardBonus']);

            Route::get('/appointments', [DoctorAppointmentController::class, 'index']);
            Route::patch('/appointments/{appointment}/status', [DoctorAppointmentController::class, 'updateStatus']);
        });
    });

Route::prefix('doctors')->group(function () {
    Route::get('/', [PublicDoctorController::class, 'index']);
    Route::get('/{doctor}', [PublicDoctorController::class, 'show']);
    Route::get('/{doctor}/available-slots', [PublicDoctorController::class, 'availableSlots']);
});

Route::prefix('appointments')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('/', [AppointmentController::class, 'index'])
            ->middleware('role:patient,guardian');

        Route::middleware('role:guardian')->group(function () {
            Route::post('/', [AppointmentController::class, 'store']);
            Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel']);
            Route::post('/{appointment}/review', [AppointmentController::class, 'storeReview']);
        });
    });

Route::prefix('subscriptions')->group(function () {
    Route::get('/plans', [SubscriptionController::class, 'plans']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/current', [SubscriptionController::class, 'current']);
        Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('/stripe/checkout', [SubscriptionController::class, 'createStripeCheckout']);
        Route::post('/stripe/verify', [SubscriptionController::class, 'verifyStripeSession']);
    });
});

Route::prefix('patient')
    ->middleware(['auth:sanctum', 'role:patient'])
    ->group(function () {
        Route::get('/dashboard', [PatientLogController::class, 'dashboard']);

        Route::get('/glucose-logs', [PatientLogController::class, 'glucoseIndex']);
        Route::post('/glucose-logs', [PatientLogController::class, 'storeGlucose']);

        Route::get('/meal-logs', [PatientLogController::class, 'mealIndex']);
        Route::post('/meal-logs', [PatientLogController::class, 'storeMeal']);

        Route::get('/insulin-logs', [PatientLogController::class, 'insulinIndex']);
        Route::post('/insulin-logs', [PatientLogController::class, 'storeInsulin']);

        Route::get('/weight-logs', [PatientLogController::class, 'weightIndex']);
        Route::post('/weight-logs', [PatientLogController::class, 'storeWeight']);

        Route::post('/pin', [LoginController::class, 'setKidPin']);

        Route::prefix('gamification')->group(function () {
            Route::get('/', [KidsGamificationController::class, 'show']);
            Route::post('/companion', [KidsGamificationController::class, 'selectCompanion']);
            Route::post('/claim/{xpTransaction}', [KidsGamificationController::class, 'claimGift']);
            Route::post('/game-score', [KidsGamificationController::class, 'submitGameScore']);
            Route::post('/avatar', [KidsGamificationController::class, 'updateAvatar']);
            Route::post('/complete-tutorial', [KidsGamificationController::class, 'completeTutorial']);
            Route::post('/unlock-item', [KidsGamificationController::class, 'unlockItem']);
            Route::get('/exercise-readiness', [KidsGamificationController::class, 'exerciseReadiness']);
            Route::post('/camera-workout', [KidsGamificationController::class, 'completeCameraWorkout']);

            Route::get('/academy', [KidsGamificationController::class, 'academyIndex']);
            Route::post('/academy/{lessonKey}/submit', [KidsGamificationController::class, 'submitAcademyQuiz']);
        });
    });

Route::prefix('ai')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::post('/analyze-meal', [AiController::class, 'analyzeMeal'])
            ->middleware('role:patient,guardian');

        Route::post('/confirm-meal', [AiController::class, 'confirmMeal'])
            ->middleware('role:patient,guardian');

        Route::post('/hero-avatar', [AiController::class, 'generateHeroAvatar'])
            ->middleware('role:patient');

        Route::get('/doctor/patients/{patient}/brief', [AiController::class, 'doctorPatientBrief'])
            ->middleware(['role:doctor', 'doctor.approved']);

        Route::get('/guardian/dependents/{patient}/daily-summary', [AiController::class, 'guardianDailySummary'])
            ->middleware('role:guardian');

        Route::get('/guardian/dependents/{patient}/weekly-summary', [AiController::class, 'guardianWeeklySummary'])
            ->middleware('role:guardian');
    });

Route::get('/avatars/{filename}', [KidsGamificationController::class, 'serveAvatar']);
