<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('full_name', 100);
            $table->text('nik')->nullable()->comment('Dienkripsi oleh aplikasi');
            $table->string('gender', 10)->nullable();
            $table->string('phone', 20);
            $table->string('email', 100)->nullable();
            $table->text('origin_address')->nullable();
            $table->string('occupation', 60)->nullable();
            $table->string('emergency_name', 100)->nullable();
            $table->string('emergency_phone', 20)->nullable();
            $table->string('emergency_relation', 40)->nullable();
            $table->string('ktp_path')->nullable()->comment('Disk privat "local"');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
