<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bukti transfer bersifat privat: hanya admin yang bisa membukanya. */
class PaymentProofController extends Controller
{
    public function __invoke(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless($request->user()?->role === UserRole::Admin, 403);
        abort_unless($payment->proof_path && Storage::disk(Payment::PROOF_DISK)->exists($payment->proof_path), 404);

        return Storage::disk(Payment::PROOF_DISK)->response($payment->proof_path, headers: [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
