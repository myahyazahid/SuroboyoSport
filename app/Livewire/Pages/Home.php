<?php

namespace App\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Booking lapangan di Surabaya')]
class Home extends Component
{
    /**
     * Cabang olahraga yang tampil di beranda. Data venue asli masuk di Tahap 2.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public function sports(): array
    {
        return [
            ['key' => 'futsal', 'label' => 'Futsal'],
            ['key' => 'badminton', 'label' => 'Badminton'],
            ['key' => 'mini-soccer', 'label' => 'Mini soccer'],
            ['key' => 'padel', 'label' => 'Padel'],
        ];
    }

    public function render(): View
    {
        return view('livewire.pages.home', [
            'sports' => $this->sports(),
        ]);
    }
}
