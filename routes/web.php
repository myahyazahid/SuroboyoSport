<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\SettlementProofController;
use App\Http\Controllers\TournamentPayoutProofController;
use App\Http\Controllers\VenueReferralController;
use App\Livewire\Pages\Account;
use App\Livewire\Pages\BookingIndex;
use App\Livewire\Pages\BookingShow;
use App\Livewire\Pages\Guide;
use App\Livewire\Pages\Home;
use App\Livewire\Pages\NotificationList;
use App\Livewire\Pages\PromoList;
use App\Livewire\Pages\TicketShow;
use App\Livewire\Pages\Tournaments\RegistrationShow;
use App\Livewire\Pages\Tournaments\TournamentBracket;
use App\Livewire\Pages\Tournaments\TournamentList;
use App\Livewire\Pages\Tournaments\TournamentRegister;
use App\Livewire\Pages\Tournaments\TournamentShow;
use App\Livewire\Pages\VenueDetail;
use App\Livewire\Pages\VenueList;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class)->name('home');
Route::livewire('/venue', VenueList::class)->name('venues.index');
Route::livewire('/venue/{venue:slug}', VenueDetail::class)->name('venues.show');
Route::get('/v/{venue:slug}', VenueReferralController::class)->name('venues.referral');
Route::livewire('/booking', BookingIndex::class)->name('bookings.index');
Route::livewire('/booking/{booking:code}', BookingShow::class)->name('bookings.show');
Route::livewire('/tiket/{booking:ticket_token}', TicketShow::class)->name('tickets.show');
Route::livewire('/akun', Account::class)->name('account');
Route::livewire('/panduan', Guide::class)->name('guide');
Route::livewire('/promo', PromoList::class)->name('promos.index');
Route::livewire('/notifikasi', NotificationList::class)->name('notifications.index');
Route::livewire('/turnamen', TournamentList::class)->name('tournaments.index');
Route::livewire('/turnamen/{tournament:slug}', TournamentShow::class)->name('tournaments.show');
Route::livewire('/turnamen/{tournament:slug}/daftar', TournamentRegister::class)->name('tournaments.register');
Route::livewire('/turnamen/{tournament:slug}/bagan', TournamentBracket::class)->name('tournaments.bracket');
Route::livewire('/pendaftaran/{registration:code}', RegistrationShow::class)->name('tournament-registrations.show');
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
Route::post('/keluar', [GoogleAuthController::class, 'logout'])->name('logout');
Route::post('/webhooks/payment/{gateway}', PaymentWebhookController::class)
    ->middleware('throttle:120,1')->name('webhooks.payment');
Route::get('/bukti-bayar/{payment}', PaymentProofController::class)->middleware('auth')->name('payments.proof');
Route::get('/bukti-settlement/{settlement}', SettlementProofController::class)->middleware('auth')->name('settlements.proof');
Route::get('/bukti-pencairan-turnamen/{payout}', TournamentPayoutProofController::class)->middleware('auth')->name('tournament-payouts.proof');
