<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Covers the unit listings ordered by date and the daily student status sync.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->index(['unit_id', 'date'], 'attendances_unit_date_index');
            $table->index(['student_id', 'date'], 'attendances_student_date_index');
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->index(['unit_id', 'status'], 'enrollments_unit_status_index');
            $table->index(['status', 'start_date', 'end_date'], 'enrollments_status_period_index');
        });

        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->index(['student_id', 'transaction_type', 'status'], 'financial_student_type_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropIndex('attendances_unit_date_index');
            $table->dropIndex('attendances_student_date_index');
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex('enrollments_unit_status_index');
            $table->dropIndex('enrollments_status_period_index');
        });

        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->dropIndex('financial_student_type_status_index');
        });
    }
};
