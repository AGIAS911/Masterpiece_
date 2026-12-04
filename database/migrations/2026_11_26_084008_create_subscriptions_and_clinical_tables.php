<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subscriptions_details', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name');
            $table->enum('target_role', ['doctor', 'guardian', 'patient']);
            $table->decimal('price', 8, 2);
            $table->integer('duration'); // days
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_id')->constrained('subscriptions_details')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'active', 'expired'])->default('pending');
            $table->boolean('is_trial')->default(false);
            $table->date('from_date');
            $table->date('to_date');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0=Sunday ... 6=Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('slot_duration_minutes')->default(30);
            $table->enum('session_type', ['online_only', 'clinic_only', 'both'])->default('both');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('doctor_patient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->enum('status', ['active', 'ended'])->default('active');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamps();

            $table->unique(['doctor_id', 'patient_id']);
        });

        Schema::create('treatment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->string('title');
            $table->text('instructions');
            $table->integer('daily_calorie_goal')->nullable();
            $table->integer('daily_carb_goal')->nullable();

            // Insulin parameters defined by doctor only
            $table->enum('insulin_regimen', ['none', 'basal_only', 'premixed', 'basal_bolus'])->default('none');
            $table->enum('insulin_timing', ['before_meal', 'after_meal'])->default('before_meal');
            $table->float('insulin_carb_ratio')->nullable();
            $table->float('insulin_sensitivity_factor')->nullable();
            $table->integer('target_glucose')->nullable()->default(110);
            $table->float('basal_dose_units')->nullable();
            $table->time('basal_time')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->enum('initiated_by', ['patient', 'doctor'])->default('patient');
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->enum('type', ['clinic', 'online'])->default('online');
            $table->string('meeting_url')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained('appointments')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 to 5
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_reviews');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('treatment_plans');
        Schema::dropIfExists('doctor_patient');
        Schema::dropIfExists('doctor_schedules');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscriptions_details');
    }
};
