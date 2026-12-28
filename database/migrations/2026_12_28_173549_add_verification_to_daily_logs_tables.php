<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['glucose_logs', 'insulin_logs', 'meal_logs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->enum('verification_status', ['pending', 'approved', 'rejected'])
                    ->default('approved')
                    ->after('patient_id');
                $table->foreignId('verified_by')
                    ->nullable()
                    ->after('verification_status')
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamp('verified_at')
                    ->nullable()
                    ->after('verified_by');
                $table->index(['patient_id', 'verification_status']);
            });
        }
    }

    public function down(): void
    {
        foreach (['glucose_logs', 'insulin_logs', 'meal_logs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex([$tableName === '' ? '' : 'patient_id', 'verification_status']);
                $table->dropConstrainedForeignId('verified_by');
                $table->dropColumn(['verification_status', 'verified_at']);
            });
        }
    }
};