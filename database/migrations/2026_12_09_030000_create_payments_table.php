<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            // manual = transfer / QRIS statis + bukti, gateway = QRIS dinamis (Tahap 8).
            $table->string('method', 20);
            $table->string('status', 20)->index();
            // Nominal yang harus ditransfer = total booking + kode unik, supaya mudah dicocokkan di mutasi.
            $table->unsignedInteger('amount');
            $table->unsignedSmallInteger('unique_code')->default(0);
            $table->string('proof_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('reject_reason')->nullable();
            $table->string('gateway_reference')->nullable();
            $table->timestamps();
        });

        // Pengaturan platform (rekening & QRIS statis) yang diubah admin dari panel, bukan dari repo.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('payments');
    }
};
