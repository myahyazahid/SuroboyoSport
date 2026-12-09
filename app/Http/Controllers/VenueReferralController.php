<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Illuminate\Http\RedirectResponse;

/**
 * Link khusus venue (/v/{slug}). Pemain yang datang dari link ini ditandai sebagai pelanggan lama
 * venue tersebut selama 30 hari, sehingga booking-nya dikenai komisi 0%.
 */
class VenueReferralController extends Controller
{
    public const COOKIE_PREFIX = 'ss_ref_';

    public const COOKIE_MINUTES = 60 * 24 * 30;

    public function __invoke(Venue $venue): RedirectResponse
    {
        abort_unless($venue->is_active, 404);

        return redirect()
            ->route('venues.show', $venue)
            ->withCookie(cookie(self::COOKIE_PREFIX.$venue->id, '1', self::COOKIE_MINUTES));
    }
}
