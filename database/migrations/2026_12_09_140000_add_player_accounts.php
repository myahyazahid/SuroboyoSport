<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Pemain masuk lewat Google, jadi tidak punya password.
            $table->string('password')->nullable()->change();
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->string('avatar_url', 500)->nullable()->after('google_id');
            // Nomor WA 62xxxx yang sudah dibuktikan lewat kode OTP. Dipakai untuk menautkan booking lama.
            $table->string('phone', 20)->nullable()->unique()->after('avatar_url');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('court_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropUnique(['phone']);
            $table->dropColumn(['google_id', 'avatar_url', 'phone', 'phone_verified_at']);
        });
    }
};
