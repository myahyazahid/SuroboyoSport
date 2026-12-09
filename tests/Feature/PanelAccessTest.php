<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_kedua_panel_bisa_dibuka(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Panel admin');
        $this->get('/mitra/login')->assertOk()->assertSee('Dashboard mitra venue');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/mitra')->assertRedirect('/mitra/login');
    }

    public function test_admin_bisa_masuk_panel_admin_dan_mitra(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Venue mitra aktif');
        $this->actingAs($admin)->get('/mitra')->assertOk();
    }

    public function test_mitra_hanya_bisa_masuk_panel_mitra(): void
    {
        $partner = User::factory()->partner()->create();

        $this->actingAs($partner)->get('/mitra')->assertOk()->assertSee('Akun belum terhubung ke venue');
        $this->actingAs($partner)->get('/admin')->assertForbidden();
    }
}
