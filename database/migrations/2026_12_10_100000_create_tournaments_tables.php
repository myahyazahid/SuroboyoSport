<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Profil penyelenggara turnamen (komunitas / EO). Satu akun user = satu penyelenggara.
        Schema::create('organizers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('instagram')->nullable();
            $table->text('description')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number', 40)->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_note')->nullable();
            $table->timestamps();
        });

        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('sport', 20);
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            // null = turnamen milik venue sendiri.
            $table->foreignId('organizer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('prize')->nullable();
            $table->text('rules')->nullable();
            $table->string('poster_path')->nullable();

            // Pengaturan dinamis per turnamen.
            $table->string('participant_type', 10);
            $table->unsignedTinyInteger('min_members')->default(1);
            $table->unsignedTinyInteger('max_members')->default(1);
            $table->unsignedSmallInteger('max_participants');
            $table->string('format', 20);
            $table->json('format_settings')->nullable();
            $table->boolean('manual_approval')->default(false);

            $table->unsignedInteger('entry_fee')->default(0);
            $table->unsignedTinyInteger('commission_percent')->default(5);
            $table->date('registration_closes_on');

            // Pemakaian lapangan: court_ids x tiap baris schedule ({date, start_hour, end_hour}).
            $table->json('court_ids');
            $table->json('schedule');
            $table->date('starts_on');
            $table->date('ends_on');

            $table->string('status', 30)->index();
            $table->unsignedInteger('venue_rent')->default(0);
            $table->string('venue_note')->nullable();
            $table->timestamp('venue_responded_at')->nullable();
            $table->foreignId('venue_responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_on']);
        });

        // Lapangan yang dipakai turnamen ditutup lewat booking berstatus "blocked" supaya
        // anti double booking (unique key booking_slots) tetap berlaku.
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('tournament_id')->nullable()->after('settlement_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_id');
        });
        Schema::dropIfExists('tournaments');
        Schema::dropIfExists('organizers');
    }
};
