<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kode promo komunitas, dibuat admin. Potongannya ditanggung platform, bukan venue.
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('description')->nullable()->comment('Contoh: komunitas futsal ITS');
            $table->string('discount_type', 10)->comment('percent / fixed');
            $table->unsignedInteger('discount_value');
            $table->unsignedInteger('max_discount')->nullable()->comment('Batas potongan untuk tipe persen');
            $table->unsignedInteger('quota')->nullable()->comment('Kosong = tanpa batas');
            $table->unsignedTinyInteger('per_phone_limit')->default(1);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->date('period_start')->comment('Senin');
            $table->date('period_end')->comment('Minggu');
            $table->unsignedInteger('bookings_count');
            $table->unsignedInteger('gross')->comment('Total sewa lapangan');
            $table->unsignedInteger('discount')->comment('Promo jam sepi (ditanggung venue)');
            $table->unsignedInteger('commission');
            $table->unsignedInteger('net')->comment('Yang ditransfer ke venue');
            $table->string('status', 20)->index()->comment('pending / transferred');
            $table->timestamp('transferred_at')->nullable();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('proof_path')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['venue_id', 'period_start']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->nullable()->after('discount')->constrained()->nullOnDelete();
            $table->unsignedInteger('code_discount')->default(0)->after('promo_code_id');
            $table->foreignId('settlement_id')->nullable()->after('commission')->constrained()->nullOnDelete();
            $table->timestamp('refunded_at')->nullable()->after('checked_in_at');
            $table->unsignedInteger('refund_amount')->nullable()->after('refunded_at');
            $table->string('refund_note')->nullable()->after('refund_amount');
            $table->foreignId('refunded_by')->nullable()->after('refund_note')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropConstrainedForeignId('settlement_id');
            $table->dropConstrainedForeignId('refunded_by');
            $table->dropColumn(['code_discount', 'refunded_at', 'refund_amount', 'refund_note']);
        });
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('promo_codes');
    }
};
