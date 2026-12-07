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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            // Nullable: an Omakase hold starts when the guest opens the Guest Form, before the guest data exists.
            $table->foreignId('guest_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('service_type', ['omakase', 'daily_cafe']);
            $table->foreignId('omakase_session_id')->nullable()->constrained('omakase_sessions')->restrictOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedTinyInteger('duration_hours')->nullable();
            $table->unsignedTinyInteger('guest_count');
            $table->text('notes')->nullable();
            $table->timestamp('agreed_rules_at')->nullable();
            $table->enum('status', ['hold', 'confirmed', 'expired', 'cancelled'])->default('hold');
            $table->dateTime('hold_expires_at')->nullable();
            $table->enum('payment_status', ['unpaid', 'paid', 'pay_at_venue'])->default('unpaid');
            $table->unsignedInteger('total_amount')->default(0);
            $table->unsignedInteger('dp_amount')->default(0);
            $table->enum('attendance', ['pending', 'present', 'absent'])->default('pending');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->enum('cancelled_by', ['guest', 'admin'])->nullable();
            $table->timestamps();

            $table->index(['date', 'service_type']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
