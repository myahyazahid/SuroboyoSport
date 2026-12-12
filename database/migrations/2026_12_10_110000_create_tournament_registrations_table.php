<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournament_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('team_name');
            $table->string('captain_name');
            $table->string('captain_phone', 20);
            $table->json('members');
            $table->string('note')->nullable();
            $table->string('status', 30)->index();
            $table->unsignedInteger('entry_fee')->default(0);
            $table->unsignedInteger('service_fee')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('commission')->default(0);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->string('decline_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->unsignedInteger('refund_amount')->nullable();
            $table->string('refund_note')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tournament_id', 'status']);
        });

        // Pembayaran dipakai bersama: untuk booking lapangan ATAU pendaftaran turnamen.
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->change();
            $table->foreignId('tournament_registration_id')->nullable()->after('booking_id')->constrained()->cascadeOnDelete();
        });

        Schema::table('wa_messages', function (Blueprint $table) {
            $table->foreignId('tournament_registration_id')->nullable()->after('booking_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('wa_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_registration_id');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_registration_id');
        });
        Schema::dropIfExists('tournament_registrations');
    }
};
