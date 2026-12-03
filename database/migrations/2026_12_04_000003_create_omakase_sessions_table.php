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
        Schema::create('omakase_sessions', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->time('start_time');
            $table->unsignedSmallInteger('duration_minutes')->default(75);
            $table->string('brewer_name', 100)->nullable();
            $table->string('shared_topic', 150)->nullable();
            $table->unsignedTinyInteger('capacity')->default(3);
            $table->boolean('is_closed')->default(false);
            $table->string('closed_reason')->nullable();
            $table->timestamps();

            $table->unique(['date', 'start_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('omakase_sessions');
    }
};
