<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->decimal('monthly_care_fee', 8, 2)->default(0)->after('clinic_fee');
        });

        Schema::create('doctor_care_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->enum('status', [
                'pending_review',
                'approved_unpaid',
                'rejected',
                'active',
                'cancelled',
                'expired',
            ])->default('pending_review');
            $table->unsignedTinyInteger('children_count')->default(1);
            $table->decimal('unit_monthly_fee', 8, 2)->default(0);
            $table->decimal('subtotal_amount', 8, 2)->default(0);
            $table->decimal('discount_amount', 8, 2)->default(0);
            $table->decimal('final_amount', 8, 2)->default(0);
            $table->text('guardian_note')->nullable();
            $table->text('doctor_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('stripe_session_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['guardian_id', 'status']);
            $table->index(['doctor_id', 'status']);
        });

        Schema::create('doctor_care_subscription_patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('care_subscription_id')
                ->constrained('doctor_care_subscriptions')
                ->cascadeOnDelete();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['care_subscription_id', 'patient_id'], 'care_sub_patient_unique');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('care_subscription_id')
                ->nullable()
                ->after('appointment_id')
                ->constrained('doctor_care_subscriptions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('care_subscription_id');
        });

        Schema::dropIfExists('doctor_care_subscription_patients');
        Schema::dropIfExists('doctor_care_subscriptions');

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn('monthly_care_fee');
        });
    }
};