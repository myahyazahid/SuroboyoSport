<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('is_active')->comment('Tampil di halaman Promo pemain');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('notifications_read_at')->nullable()->comment('Terakhir pemain membuka halaman Notifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', fn (Blueprint $table) => $table->dropColumn('is_public'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notifications_read_at'));
    }
};
