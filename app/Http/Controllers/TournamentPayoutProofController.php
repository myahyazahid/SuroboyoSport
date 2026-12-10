<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\TournamentPayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bukti transfer pencairan turnamen: admin, staf venue penerima, atau akun EO penerima. */
class TournamentPayoutProofController extends Controller
{
    public function __invoke(Request $request, TournamentPayout $payout): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->role === UserRole::Admin
            || ($payout->venue_id !== null && $user->venue_id === $payout->venue_id)
            || ($payout->organizer_id !== null && $payout->organizer?->user_id === $user->id)), 403);
        abort_unless($payout->proof_path && Storage::disk(TournamentPayout::PROOF_DISK)->exists($payout->proof_path), 404);

        return Storage::disk(TournamentPayout::PROOF_DISK)->response($payout->proof_path, headers: [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
