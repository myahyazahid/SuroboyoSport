<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Token acak untuk link e-tiket (/tiket/{token}). Sengaja bukan kode booking
        // supaya link tiket tidak bisa ditebak dari kode yang dibacakan ke penjaga venue.
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('ticket_token', 40)->nullable()->unique()->after('code');
        });

        DB::table('bookings')->whereNull('ticket_token')->orderBy('id')->each(function (object $row): void {
            DB::table('bookings')->where('id', $row->id)->update(['ticket_token' => Str::random(32)]);
        });

        // Riwayat setiap WA yang dikirim aplikasi, supaya admin bisa melihat yang gagal dan mengirim ulang.
        Schema::create('wa_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40)->comment('booking_paid, payment_rejected, venue_new_booking, admin_new_proof');
            $table->string('recipient', 80)->comment('Nomor 62xxx atau ID grup');
            $table->text('body');
            $table->string('status', 20)->index()->comment('queued, sent, failed');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('provider_message_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_messages');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['ticket_token']);
            $table->dropColumn('ticket_token');
        });
    }
};
