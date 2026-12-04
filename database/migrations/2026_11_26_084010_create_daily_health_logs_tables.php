<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('glucose_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->integer('reading_value');
            $table->string('measurement_time')->nullable(); // قبل الأكل / بعد الأكل / النوم
            $table->date('logged_date');
            $table->time('logged_time');
            $table->timestamps();

            $table->index(['patient_id', 'logged_date']);
        });

        Schema::create('meal_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->enum('meal_type', ['breakfast', 'lunch', 'dinner', 'snack'])->default('snack');
            $table->string('food_name');
            $table->integer('calories')->default(0);
            $table->float('carbs_grams')->default(0);
            $table->float('sugar_grams')->default(0);
            $table->string('glycemic_index')->nullable();
            $table->enum('input_source', ['image', 'text', 'quick_list'])->default('image');
            $table->string('image_url')->nullable();
            $table->text('ai_advice')->nullable();
            $table->date('logged_date');
            $table->time('logged_time');
            $table->timestamps();

            $table->index(['patient_id', 'logged_date']);
        });

        Schema::create('weight_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->float('weight');
            $table->date('logged_date');
            $table->timestamps();

            $table->index(['patient_id', 'logged_date']);
        });

        Schema::create('insulin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('meal_log_id')->nullable()->constrained('meal_logs')->nullOnDelete();
            $table->foreignId('glucose_log_id')->nullable()->constrained('glucose_logs')->nullOnDelete();
            $table->enum('insulin_type', ['rapid', 'basal', 'premixed'])->default('rapid');
            $table->float('units');
            $table->date('logged_date');
            $table->time('logged_time');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'logged_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insulin_logs');
        Schema::dropIfExists('weight_logs');
        Schema::dropIfExists('meal_logs');
        Schema::dropIfExists('glucose_logs');
    }
};
