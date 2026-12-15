<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_and_style_guide_render_for_authenticated_user(): void
    {
        $user = $this->admin();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Analisis Sentimen')
            ->assertSee('Belum ada data ulasan');   // tanpa data, dashboard menampilkan keadaan kosong

        $this->actingAs($user)->get('/style-guide')
            ->assertOk()
            ->assertSee('Warna Sentimen');
    }
}
