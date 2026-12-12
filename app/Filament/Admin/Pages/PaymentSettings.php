<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Support\PaymentMethods;
use App\Support\Phone;
use App\Support\PlatformPayment;
use App\Support\SupportContact;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Metode bayar aktif + rekening & QRIS statis platform yang ditampilkan di halaman bayar pemain. */
class PaymentSettings extends Page
{
    protected string $view = 'filament.admin.pages.payment-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Pembayaran';

    protected static ?string $title = 'Pengaturan pembayaran';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'bank_name' => Setting::get('payment.bank_name'),
            'account_number' => Setting::get('payment.account_number'),
            'account_name' => Setting::get('payment.account_name'),
            'qris_path' => Setting::get('payment.qris_path'),
            'note' => Setting::get('payment.note'),
            'gateway_enabled' => Setting::get('payment.gateway_enabled', '1') === '1',
            'manual_enabled' => Setting::get('payment.manual_enabled', '1') === '1',
            'support_whatsapp' => Setting::get('support.whatsapp'),
            'support_hours' => Setting::get('support.hours'),
            'tournament_service_fee' => (int) Setting::get('tournament.service_fee', (string) config('tournament.service_fee')),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Metode pembayaran')
                    ->description('Pilihan yang muncul di checkout pemain. Kalau keduanya aktif, QRIS otomatis jadi pilihan yang disarankan.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('gateway_enabled')->label('QRIS otomatis')
                            ->helperText(fn () => ($gateway = PaymentMethods::gateway())
                                ? 'Lewat '.$gateway->label().'. Lunas otomatis dari webhook, tanpa approve admin.'
                                : 'Belum bisa dinyalakan: isi PAYMENT_GATEWAY & kunci API di .env server (lihat docs/deploy.md).')
                            ->disabled(fn () => ! PaymentMethods::gatewayConfigured()),
                        Toggle::make('manual_enabled')->label('Transfer manual')
                            ->helperText('Transfer bank / QRIS statis + upload bukti, dicek admin. Tetap dipakai sebagai cadangan kalau QRIS otomatis mati.'),
                    ]),
                Section::make('Rekening platform')
                    ->description('Pemain mentransfer ke rekening ini, lalu admin mencocokkan nominal unik di mutasi.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('bank_name')->label('Bank')->placeholder('BCA'),
                        TextInput::make('account_number')->label('No. rekening'),
                        TextInput::make('account_name')->label('Atas nama'),
                    ]),
                Section::make('QRIS statis')
                    ->description('Unggah gambar QRIS merchant. Pemain bisa scan dan mengetik nominal sendiri.')
                    ->schema([
                        FileUpload::make('qris_path')->hiddenLabel()->image()->disk('public')->directory('platform')
                            ->maxSize(2048),
                    ]),
                Section::make('Catatan untuk pemain')
                    ->schema([
                        Textarea::make('note')->hiddenLabel()->rows(2)
                            ->placeholder('Contoh: Verifikasi jam 08.00–23.00. Di luar jam itu dicek pagi berikutnya.'),
                    ]),
                Section::make('Kontak bantuan pemain')
                    ->description('Muncul sebagai "Chat admin di WhatsApp" di tab Saya dan halaman panduan. Kosongkan nomor untuk menyembunyikan.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('support_whatsapp')->label('Nomor WhatsApp admin')->tel()->placeholder('0812 3456 7890')
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                if (filled($value) && ! Phone::normalize($value)) {
                                    $fail('Nomor WhatsApp belum benar.');
                                }
                            }),
                        TextInput::make('support_hours')->label('Jam balas')->placeholder(SupportContact::DEFAULT_HOURS)->maxLength(40),
                    ]),
                Section::make('Turnamen')
                    ->description('Biaya layanan dibayar pemain per pendaftaran berbayar. Turnamen gratis tidak dikenai biaya layanan. Komisi platform '.config('tournament.commission_percent').'% dipotong dari biaya pendaftaran saat pencairan.')
                    ->schema([
                        TextInput::make('tournament_service_fee')->label('Biaya layanan per pendaftaran')->prefix('Rp')
                            ->numeric()->integer()->minValue(0)->maxValue(100000)->required(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        // Toggle QRIS yang dinonaktifkan (gateway belum dikonfigurasi) tidak ikut terkirim: pakai nilai lama.
        $state['gateway_enabled'] ??= Setting::get('payment.gateway_enabled', '1') === '1';
        $gatewayOn = PaymentMethods::gatewayConfigured() && ($state['gateway_enabled'] ?? false);

        if (! $gatewayOn && ! ($state['manual_enabled'] ?? false)) {
            Notification::make()->title('Minimal satu metode pembayaran harus aktif')->danger()->send();

            return;
        }

        Setting::putMany([
            'payment.gateway_enabled' => ($state['gateway_enabled'] ?? false) ? '1' : '0',
            'payment.manual_enabled' => ($state['manual_enabled'] ?? false) ? '1' : '0',
        ]);

        Setting::putMany(collect(PlatformPayment::KEYS)
            ->mapWithKeys(fn (string $key) => [$key => $state[str($key)->after('payment.')->toString()] ?? null])
            ->all());

        Setting::putMany([
            'support.whatsapp' => Phone::normalize($state['support_whatsapp'] ?? null),
            'support.hours' => filled($state['support_hours'] ?? null) ? trim($state['support_hours']) : null,
            'tournament.service_fee' => (string) (int) ($state['tournament_service_fee'] ?? config('tournament.service_fee')),
        ]);

        Notification::make()->title('Pengaturan pembayaran disimpan')->success()->send();
    }
}
