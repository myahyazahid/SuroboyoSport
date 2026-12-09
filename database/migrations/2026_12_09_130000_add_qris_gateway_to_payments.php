<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Nama driver (midtrans/fake) dan data QR dinamis dari payment gateway.
            $table->string('gateway', 20)->nullable()->after('method');
            $table->text('qr_string')->nullable()->after('gateway_reference');
            $table->string('qr_url')->nullable()->after('qr_string');
            $table->timestamp('gateway_expires_at')->nullable()->after('qr_url');
            $table->timestamp('paid_at')->nullable()->after('gateway_expires_at');
            $table->index('gateway_reference');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['gateway_reference']);
            $table->dropColumn(['gateway', 'qr_string', 'qr_url', 'gateway_expires_at', 'paid_at']);
        });
    }
};
