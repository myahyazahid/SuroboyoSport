<?php

namespace App\Services;

use App\Exceptions\InvalidPromoCodeException;
use App\Models\PromoCode;
use Carbon\CarbonImmutable;

class PromoCodeService
{
    /**
     * Cek kode promo untuk nomor WA tertentu. Nomor boleh kosong saat pemain baru mengetik kode;
     * batas per nomor dicek lagi saat booking dibuat.
     *
     * @throws InvalidPromoCodeException
     */
    public function validate(string $input, ?string $phone = null): PromoCode
    {
        $code = PromoCode::where('code', strtoupper(trim($input)))->first();
        $today = CarbonImmutable::today();

        if (! $code || ! $code->is_active) {
            throw new InvalidPromoCodeException('Kode promo tidak ditemukan.');
        }

        if ($code->starts_on->gt($today) || ($code->ends_on && $code->ends_on->lt($today))) {
            throw new InvalidPromoCodeException('Kode promo ini sedang tidak berlaku.');
        }

        if ($code->quota !== null && $code->activeBookings()->count() >= $code->quota) {
            throw new InvalidPromoCodeException('Kuota kode promo ini sudah habis.');
        }

        if ($phone && $code->activeBookings()->where('customer_phone', $phone)->count() >= $code->per_phone_limit) {
            throw new InvalidPromoCodeException('Nomor WhatsApp ini sudah memakai kode promo tersebut.');
        }

        return $code;
    }
}
