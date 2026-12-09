<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Dipakai untuk link khusus venue (/v/{slug}) yang menandai pelanggan lama (komisi 0%).
            $table->string('slug')->unique();
            $table->string('address');
            $table->string('district')->nullable()->comment('Kecamatan');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('whatsapp', 20)->nullable()->comment('Nomor WA venue untuk notifikasi booking');
            $table->string('instagram')->nullable();
            $table->text('description')->nullable();
            $table->json('facilities')->nullable()->comment('Contoh: ["Parkir", "Musala"]');
            $table->string('photo_path')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // Staf/pemilik venue terhubung ke satu venue. Admin tidak punya venue.
            $table->foreignId('venue_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sport', 20)->index();
            $table->string('surface')->nullable()->comment('Jenis lantai, contoh: vinyl, rumput sintetis');
            $table->boolean('is_indoor')->default(true);
            // Harga dasar per jam, dipakai kalau tidak ada aturan harga yang cocok.
            $table->unsignedInteger('base_price');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('operating_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            // 1 = Senin ... 7 = Minggu (ISO-8601)
            $table->unsignedTinyInteger('day_of_week');
            // Slot per jam: buka 8 dan tutup 23 berarti slot 08:00 sampai 22:00. Tutup 24 = tengah malam.
            $table->unsignedTinyInteger('open_hour');
            $table->unsignedTinyInteger('close_hour');
            $table->timestamps();

            $table->unique(['court_id', 'day_of_week']);
        });

        Schema::create('price_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable()->comment('Contoh: peak, off-peak, akhir pekan');
            $table->json('days')->comment('Hari berlaku, 1 = Senin ... 7 = Minggu');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedInteger('price');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_rules');
        Schema::dropIfExists('operating_hours');
        Schema::dropIfExists('courts');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venue_id');
        });
        Schema::dropIfExists('venues');
    }
};
