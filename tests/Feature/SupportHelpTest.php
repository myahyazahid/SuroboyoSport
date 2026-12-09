<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_page_explains_booking_and_payment(): void
    {
        $this->get('/panduan')->assertOk()
            ->assertSee('Cara booking & bayar')
            ->assertSee('Pilih lapangan & jam')
            ->assertSee('Terima e-tiket di WhatsApp');
    }

    public function test_account_shows_help_with_admin_chat_only_when_number_is_set(): void
    {
        config(['whatsapp.admin_target' => null]);

        $this->get('/akun')->assertOk()->assertSee('Cara booking')->assertDontSee('Chat admin di WhatsApp');

        Setting::putMany(['support.whatsapp' => '6281299990000', 'support.hours' => '09.00–21.00']);

        $this->get('/akun')->assertOk()
            ->assertSee('Chat admin di WhatsApp')
            ->assertSee('https://wa.me/6281299990000', false)
            ->assertSee('Balas jam 09.00–21.00');
    }

    public function test_admin_target_group_id_is_not_used_as_chat_number(): void
    {
        config(['whatsapp.admin_target' => '120363000000000@g.us']);
        $this->get('/akun')->assertDontSee('Chat admin di WhatsApp');

        config(['whatsapp.admin_target' => '0812 1111 2222']);
        $this->get('/akun')->assertSee('https://wa.me/6281211112222', false);
    }
}
