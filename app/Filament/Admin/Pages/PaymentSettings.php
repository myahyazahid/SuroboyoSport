<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Support\PlatformPayment;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Rekening & QRIS statis platform yang ditampilkan di halaman bayar pemain. */
class PaymentSettings extends Page
{
    protected string $view = 'filament.admin.pages.payment-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Pengaturan pembayaran';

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
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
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
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        Setting::putMany(collect(PlatformPayment::KEYS)
            ->mapWithKeys(fn (string $key) => [$key => $state[str($key)->after('payment.')->toString()] ?? null])
            ->all());

        Notification::make()->title('Pengaturan pembayaran disimpan')->success()->send();
    }
}
