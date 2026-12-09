<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Booking offline & blokir slot dibuat staf venue dari papan jadwal.
            $table->string('note')->nullable()->after('customer_phone');
            $table->foreignId('created_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
            $table->timestamp('checked_in_at')->nullable()->after('cancelled_at');
        });

        Schema::table('booking_slots', function (Blueprint $table) {
            // Potongan promo jam sepi untuk jam ini (dipakai laporan "terisi lewat promo").
            $table->unsignedInteger('discount')->default(0)->after('price');
        });

        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('days')->comment('Hari berlaku, 1 = Senin ... 7 = Minggu');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedTinyInteger('discount_percent');
            $table->json('court_ids')->nullable()->comment('Kosong = semua lapangan venue');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['venue_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
        Schema::table('booking_slots', fn (Blueprint $table) => $table->dropColumn('discount'));
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['note', 'checked_in_at']);
        });
    }
};
