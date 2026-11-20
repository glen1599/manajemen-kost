<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();

            // Data calon penyewa
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email', 100)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('occupation', 60)->nullable();
            $table->date('planned_move_in');
            $table->unsignedTinyInteger('duration_months');
            $table->dateTime('survey_at')->nullable();
            $table->text('message')->nullable();

            // Proses oleh pemilik
            $table->string('status', 20)->default('baru');
            $table->unsignedInteger('dp_amount')->nullable();
            $table->date('dp_deadline')->nullable();
            $table->dateTime('dp_paid_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('handled_at')->nullable();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['room_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
