<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A null unit means the plan is offered by every unit.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->foreignId('unit_id')->nullable()->after('id')->constrained('units')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
        });
    }
};
