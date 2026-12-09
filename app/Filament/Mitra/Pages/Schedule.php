<?php

namespace App\Filament\Mitra\Pages;

use App\Exceptions\SlotUnavailableException;
use App\Filament\Mitra\Concerns\ManagesVenueBookings;
use App\Models\Court;
use App\Services\VenueBookingService;
use App\Support\IndoDate;
use App\Support\Phone;
use App\Support\VenueSchedule;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Papan jadwal per lapangan: lihat semua booking hari itu, isi slot kosong, cek kode booking. */
class Schedule extends Page
{
    use ManagesVenueBookings;

    protected string $view = 'filament.mitra.pages.schedule';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Jadwal';

    protected static ?string $title = 'Jadwal';

    protected static ?string $slug = 'jadwal';

    protected static ?int $navigationSort = 10;

    #[Url(as: 'tanggal')]
    public string $date = '';

    public string $lookup = '';

    public ?string $lookupError = null;

    public static function canAccess(): bool
    {
        return filled(auth()->user()?->venue_id);
    }

    public function mount(): void
    {
        $this->date = $this->day()->toDateString();
    }

    public function day(): CarbonImmutable
    {
        try {
            $day = CarbonImmutable::parse($this->date ?: today())->startOfDay();
        } catch (\Throwable) {
            $day = CarbonImmutable::today();
        }

        $max = today()->addDays((int) config('booking.venue_days_ahead'));

        return $day->gt($max) ? CarbonImmutable::parse($max) : $day;
    }

    public function shiftDay(int $days): void
    {
        $this->date = $this->day()->addDays($days)->toDateString();
    }

    public function goToday(): void
    {
        $this->date = today()->toDateString();
    }

    public function getSubheading(): ?string
    {
        return 'Ketuk slot kosong untuk mencatat booking offline atau memblokir jam. Ketuk booking untuk melihat detail.';
    }

    /** Cari booking dari kode / link e-tiket, lalu buka detailnya. */
    public function findBooking(VenueBookingService $service): void
    {
        $this->lookupError = null;
        $booking = $service->find(auth()->user(), $this->lookup);

        if (! $booking) {
            $this->lookupError = 'Kode booking tidak ditemukan di venue ini.';

            return;
        }

        $this->lookup = '';
        $this->date = $booking->date;
        $this->mountAction('bookingDetail', ['booking' => $booking->id]);
    }

    public function fillSlotAction(): Action
    {
        return Action::make('fillSlot')
            ->modalHeading(function (array $arguments): string {
                $court = $this->slotCourt($arguments);

                return ($court?->name ?? 'Slot').' · '.IndoDate::short($this->day()).sprintf(', %02d:00', (int) ($arguments['hour'] ?? 0));
            })
            ->modalWidth('md')
            ->modalSubmitActionLabel('Simpan')
            ->schema(fn (array $arguments): array => [
                ToggleButtons::make('mode')->hiddenLabel()->inline()->live()
                    ->options(['offline' => 'Booking offline', 'block' => 'Blokir slot'])
                    ->icons(['offline' => 'heroicon-o-user-plus', 'block' => 'heroicon-o-no-symbol'])
                    ->default('offline')->required(),
                Select::make('hours')->label('Durasi')->required()->native(false)
                    ->options(fn () => $this->durationOptions($arguments))
                    ->default(1),
                TextInput::make('name')->label('Nama pemesan')->maxLength(60)
                    ->visible(fn (Get $get) => $get('mode') === 'offline')
                    ->required(fn (Get $get) => $get('mode') === 'offline'),
                TextInput::make('phone')->label('Nomor WhatsApp (opsional)')->tel()->placeholder('0812 3456 7890')
                    ->visible(fn (Get $get) => $get('mode') === 'offline')
                    ->rule(fn () => function (string $attribute, $value, $fail): void {
                        if (filled($value) && ! Phone::normalize($value)) {
                            $fail('Nomor WhatsApp belum benar.');
                        }
                    }),
                TextInput::make('note')->maxLength(120)
                    ->label(fn (Get $get) => $get('mode') === 'block' ? 'Alasan blokir' : 'Catatan (opsional)')
                    ->placeholder(fn (Get $get) => $get('mode') === 'block' ? 'Contoh: perbaikan lampu, dipakai turnamen' : 'Contoh: sudah DP Rp50.000')
                    ->required(fn (Get $get) => $get('mode') === 'block'),
            ])
            ->action(function (array $data, array $arguments, VenueBookingService $service): void {
                $court = $this->slotCourt($arguments);
                $start = (int) $arguments['hour'];
                $hours = range($start, $start + max(1, (int) $data['hours']) - 1);

                try {
                    $booking = $data['mode'] === 'block'
                        ? $service->block(auth()->user(), $court, $this->day(), $hours, $data['note'])
                        : $service->createOffline(auth()->user(), $court, $this->day(), $hours, trim($data['name']), Phone::normalize($data['phone'] ?? null), $data['note'] ?? null);
                } catch (SlotUnavailableException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()
                    ->title($booking->isBlock() ? 'Slot diblokir' : "Booking offline {$booking->code} tersimpan")
                    ->body("{$court->name} · {$booking->timeLabel()}")
                    ->success()->send();
            });
    }

    /** @param array<string, mixed> $arguments */
    private function slotCourt(array $arguments): ?Court
    {
        return Court::where('venue_id', auth()->user()?->venue_id)->with(['operatingHours'])->find((int) ($arguments['court'] ?? 0));
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<int, string>
     */
    private function durationOptions(array $arguments): array
    {
        $court = $this->slotCourt($arguments);
        if (! $court) {
            return [];
        }

        $run = (new VenueSchedule($court->venue, $this->day()))->freeRunFrom($court, (int) ($arguments['hour'] ?? 0));

        return collect($run)->values()->mapWithKeys(fn (int $h, int $i) => [
            $i + 1 => sprintf('%d jam (sampai %02d:00)', $i + 1, $h + 1),
        ])->all();
    }

    protected function getViewData(): array
    {
        return [
            'schedule' => new VenueSchedule(auth()->user()->venue, $this->day()),
        ];
    }
}
