<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('specialization');
            $table->unsignedInteger('experience_years')->default(0);
            $table->enum('consultation_mode', ['online_only', 'clinic_only', 'both'])->default('both');
            $table->string('clinic_address')->nullable();
            $table->text('bio')->nullable();
            $table->decimal('online_fee', 8, 2)->default(0);
            $table->decimal('clinic_fee', 8, 2)->default(0);
            $table->string('cliq_alias')->nullable();
            $table->string('license_image')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->enum('ui_mode', ['kids', 'adult'])->default('adult');

            // Guardian link
            $table->foreignId('guardian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guardian_relationship', 50)->nullable();
            $table->string('emergency_contact', 30)->nullable();

            // Kids login & identity
            $table->string('login_code', 10)->unique()->nullable();
            $table->date('date_of_birth');
            $table->enum('gender', ['male', 'female']);

            // Medical profile
            $table->enum('health_condition', ['diabetes', 'obesity', 'both'])->default('diabetes');
            $table->string('diabetes_type')->nullable();
            $table->float('height_cm')->nullable();
            $table->float('current_weight')->nullable();
            $table->float('target_weight')->nullable();
            $table->float('hba1c_latest')->nullable();
            $table->integer('daily_calorie_goal')->nullable();
            $table->integer('daily_carb_goal')->nullable();

            // Active insulin settings (synced from active treatment plan)
            $table->enum('insulin_regimen', ['none', 'basal_only', 'premixed', 'basal_bolus'])->default('none');
            $table->enum('insulin_timing', ['before_meal', 'after_meal'])->default('before_meal');
            $table->float('insulin_carb_ratio')->nullable();
            $table->float('insulin_sensitivity_factor')->nullable();
            $table->integer('target_glucose')->nullable()->default(110);
            $table->float('basal_dose_units')->nullable();
            $table->time('basal_time')->nullable();

            $table->timestamps();
        });

        Schema::create('kids_gamification', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained('patients')->cascadeOnDelete();
            $table->integer('total_xp')->default(0);
            $table->integer('current_level')->default(1);
            $table->json('unlocked_items')->nullable();
            $table->string('ai_avatar_url')->nullable();
            $table->text('ai_avatar_prompt')->nullable();
            $table->boolean('has_completed_tutorial')->default(false);
            $table->integer('game_high_score')->default(0);
            $table->timestamps();
        });

        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('awarded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('source_type', [
                'meal_log',
                'glucose_log',
                'weight_log',
                'insulin_log',
                'game',
                'doctor_bonus',
                'guardian_deduction',
            ]);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->integer('points');
            $table->string('message')->nullable();
            $table->boolean('is_claimed')->default(true);
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_transactions');
        Schema::dropIfExists('kids_gamification');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('doctors');
    }
};
