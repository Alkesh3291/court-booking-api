<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('slot_id')->constrained('slots')->restrictOnDelete();
            $table->enum('status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('confirmed_slot_id')->nullable()->storedAs("CASE WHEN status = 'confirmed' THEN slot_id ELSE NULL END");
            $table->timestamps();
            // $table->unique(['user_id', 'slot_id'], 'bookings_user_slot_unique');
            $table->unique('confirmed_slot_id', 'bookings_confirmed_slot_unique');
            $table->index(['slot_id', 'status'], 'bookings_slot_status_index');
            $table->index(['user_id', 'id'], 'bookings_user_id_index');
            });
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_cancelled_at CHECK (status = "cancelled" AND cancelled_at IS NOT NULL OR status = "confirmed" AND cancelled_at IS NULL)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
