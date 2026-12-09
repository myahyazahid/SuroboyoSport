<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bukti transfer settlement: bisa dibuka admin dan staf venue yang bersangkutan. */
class SettlementProofController extends Controller
{
    public function __invoke(Request $request, Settlement $settlement): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->role === UserRole::Admin || ($user?->venue_id !== null && $user->venue_id === $settlement->venue_id), 403);
        abort_unless($settlement->proof_path && Storage::disk(Settlement::PROOF_DISK)->exists($settlement->proof_path), 404);

        return Storage::disk(Settlement::PROOF_DISK)->response($settlement->proof_path, headers: [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
