@props(['status'])
@php
    $classes = match ($status) {
        \App\Enums\BookingStatus::AwaitingPayment, \App\Enums\BookingStatus::AwaitingVerification => 'border-promo-line bg-promo-bg text-promo-text',
        \App\Enums\BookingStatus::Paid => 'border-transparent bg-ok-bg text-ok',
        \App\Enums\BookingStatus::Rejected => 'border-transparent bg-danger-bg text-danger',
        default => 'border-line2 bg-off text-muted',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-full border px-2.5 py-1 font-mono text-[11px] uppercase tracking-[0.06em]', $classes]) }}>{{ $status->label() }}</span>
