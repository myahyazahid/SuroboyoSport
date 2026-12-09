<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PlayerAuth
{
    /** Tombol login Google hanya tampil kalau kredensial sudah diisi di .env. */
    public static function googleEnabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /** Pemain yang sedang login. Admin/mitra yang kebetulan login di browser yang sama dianggap tamu. */
    public static function player(): ?User
    {
        $user = Auth::user();

        return $user instanceof User && $user->isPlayer() ? $user : null;
    }
}
