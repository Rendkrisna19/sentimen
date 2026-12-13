<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_can_open_dashboard_but_not_admin_pages(): void
    {
        $manager = $this->manager();

        $this->actingAs($manager)->get('/dashboard')->assertOk();

        foreach (['/reviews', '/reviews/create', '/preprocessing', '/style-guide'] as $url) {
            $this->actingAs($manager)->get($url)->assertForbidden();
        }
        $this->actingAs($manager)->post('/preprocessing/run', ['after_id' => 0, 'reprocess' => false])->assertForbidden();
        $this->actingAs($manager)->delete('/reviews')->assertForbidden();
    }

    public function test_user_without_role_cannot_open_admin_pages(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->actingAs(User::factory()->create())->get('/reviews')->assertForbidden();
    }

    public function test_sidebar_matches_role(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertSee('Data Ulasan')->assertSee('Preprocessing');
        $this->actingAs($this->manager())->get('/dashboard')->assertDontSee('Data Ulasan')->assertDontSee('Preprocessing')->assertSee('Visualisasi');
    }

    public function test_seeded_accounts_have_roles(): void
    {
        $this->seed();

        $this->assertTrue(User::firstWhere('email', 'admin@gmail.com')->hasRole('admin'));
        $this->assertTrue(User::firstWhere('email', 'manajemen@gmail.com')->hasRole('manajemen'));
    }
}
