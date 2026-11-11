<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ojt_hour_adjustments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ojt_assignment_id')
                ->constrained('ojt_assignments')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Positive or negative adjustment in minutes.
            $table->integer('minutes_delta');

            // Total hours recorded at the time of adjustment.
            $table->unsignedInteger('previous_total_minutes');
            $table->unsignedInteger('new_total_minutes');

            // Required explanation from the administrator.
            $table->text('reason');

            $table->timestamps();

            $table->index([
                'ojt_assignment_id',
                'created_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ojt_hour_adjustments');
    }
};