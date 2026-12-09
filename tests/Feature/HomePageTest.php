<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_pemain_bisa_dibuka_tanpa_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Venue di sekitarmu')
            ->assertSee('manifest.webmanifest', escape: false)
            ->assertSee('ss-theme', escape: false);
    }

    public function test_manifest_pwa_valid_dan_ikonnya_ada(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Suroboyo Sport', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_dan_halaman_offline_tersedia(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
    }
}
