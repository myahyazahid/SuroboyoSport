<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournament_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 20); // group | league | knockout
            $table->string('group_label', 4)->nullable();
            $table->unsignedSmallInteger('round');
            $table->unsignedSmallInteger('position');
            $table->boolean('is_third_place')->default(false);
            $table->foreignId('home_registration_id')->nullable()->constrained('tournament_registrations')->nullOnDelete();
            $table->foreignId('away_registration_id')->nullable()->constrained('tournament_registrations')->nullOnDelete();
            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();
            $table->foreignId('winner_registration_id')->nullable()->constrained('tournament_registrations')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('next_match_id')->nullable()->constrained('tournament_matches')->nullOnDelete();
            $table->string('next_slot', 4)->nullable();
            $table->foreignId('loser_next_match_id')->nullable()->constrained('tournament_matches')->nullOnDelete();
            $table->string('loser_next_slot', 4)->nullable();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable();
            $table->string('note', 120)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['tournament_id', 'stage', 'round']);
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->timestamp('bracket_generated_at')->nullable()->after('cancel_reason');
            $table->timestamp('finished_at')->nullable()->after('bracket_generated_at');
            $table->foreignId('champion_registration_id')->nullable()->after('finished_at')->constrained('tournament_registrations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('champion_registration_id');
            $table->dropColumn(['bracket_generated_at', 'finished_at']);
        });
        Schema::dropIfExists('tournament_matches');
    }
};
