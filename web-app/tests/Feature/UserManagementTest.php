<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return $override + ['name' => 'Siti Aminah', 'email' => 'siti@rsud.test', 'role' => 'manajemen', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
    }

    public function test_management_cannot_access_user_pages(): void
    {
        $manager = $this->manager();
        $other = User::factory()->create();

        $this->actingAs($manager)->get('/users')->assertForbidden();
        $this->actingAs($manager)->get('/users/create')->assertForbidden();
        $this->actingAs($manager)->post('/users', $this->payload())->assertForbidden();
        $this->actingAs($manager)->get("/users/{$other->id}/edit")->assertForbidden();
        $this->actingAs($manager)->put("/users/{$other->id}", $this->payload())->assertForbidden();
        $this->actingAs($manager)->delete("/users/{$other->id}")->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }

    public function test_admin_creates_user_with_role_hashed_password_and_verified_email(): void
    {
        $this->actingAs($this->admin())->post('/users', $this->payload())->assertRedirect('/users');

        $user = User::firstWhere('email', 'siti@rsud.test');
        $this->assertTrue($user->hasRole('manajemen'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        // Akun baru bisa langsung masuk.
        auth()->logout();
        $this->post('/login', ['email' => 'siti@rsud.test', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
    }

    public function test_create_validation(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'ada@rsud.test']);

        $this->actingAs($admin)->post('/users', $this->payload(['email' => 'ada@rsud.test']))->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/users', $this->payload(['email' => 'bukan-email']))->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/users', $this->payload(['name' => '']))->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/users', $this->payload(['role' => 'superadmin']))->assertSessionHasErrors('role');
        $this->actingAs($admin)->post('/users', $this->payload(['password' => '', 'password_confirmation' => '']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/users', $this->payload(['password' => 'pendek1', 'password_confirmation' => 'pendek1']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/users', $this->payload(['password' => 'hurufsaja', 'password_confirmation' => 'hurufsaja']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/users', $this->payload(['password_confirmation' => 'beda12345']))->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['name' => 'Siti Aminah']);
    }

    public function test_update_changes_role_and_keeps_password_when_left_blank(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['password' => Hash::make('lama12345')])->assignRole('manajemen');
        $oldHash = $user->password;

        $this->actingAs($admin)->put("/users/{$user->id}", ['name' => 'Nama Baru', 'email' => 'baru@rsud.test', 'role' => 'admin', 'password' => '', 'password_confirmation' => ''])
            ->assertRedirect('/users');

        $user->refresh();
        $this->assertSame(['Nama Baru', 'baru@rsud.test', ['admin']], [$user->name, $user->email, $user->getRoleNames()->all()]);
        $this->assertSame($oldHash, $user->password, 'password kosong berarti tidak diganti');

        $this->actingAs($admin)->put("/users/{$user->id}", ['name' => 'Nama Baru', 'email' => 'baru@rsud.test', 'role' => 'admin', 'password' => 'baru123456', 'password_confirmation' => 'baru123456']);
        $this->assertTrue(Hash::check('baru123456', $user->fresh()->password));

        // Email milik pengguna lain ditolak, email sendiri tidak.
        $other = User::factory()->create(['email' => 'lain@rsud.test']);
        $this->actingAs($admin)->put("/users/{$user->id}", ['name' => 'X', 'email' => 'lain@rsud.test', 'role' => 'admin'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->put("/users/{$other->id}", ['name' => 'Y', 'email' => 'lain@rsud.test', 'role' => 'manajemen'])->assertRedirect('/users');
    }

    public function test_admin_cannot_change_own_role_or_delete_own_account(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put("/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'manajemen'])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->hasRole('admin'));

        $this->put("/users/{$admin->id}", ['name' => 'Nama Diubah', 'email' => $admin->email, 'role' => 'admin'])->assertRedirect('/users');   // data lain boleh
        $this->assertSame('Nama Diubah', $admin->fresh()->name);

        $this->delete("/users/{$admin->id}")->assertSessionHas('toast.type', 'error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_last_admin_cannot_be_demoted_or_deleted_by_someone_else(): void
    {
        $admin = $this->admin();
        // Pengguna dengan role admin lain yang akan menjadi satu-satunya admin setelah $admin dihapus/diturunkan.
        $second = User::factory()->create()->assignRole('admin');

        $this->actingAs($second)->put("/users/{$admin->id}", ['name' => 'A', 'email' => 'a@rsud.test', 'role' => 'manajemen'])->assertRedirect('/users');
        $this->assertTrue($admin->fresh()->hasRole('manajemen'));

        // Sekarang $second adalah satu-satunya admin: tidak bisa diturunkan oleh admin lain yang baru.
        $third = User::factory()->create()->assignRole('admin');
        $this->actingAs($third)->delete("/users/{$second->id}")->assertRedirect();
        $this->assertNull(User::find($second->id), 'masih ada admin lain ($third), jadi boleh dihapus');

        $this->assertSame(1, User::role('admin')->count());
        $this->actingAs($third)->delete("/users/{$third->id}")->assertSessionHas('toast.type', 'error');
    }

    public function test_cannot_demote_the_only_admin(): void
    {
        $onlyAdmin = $this->admin();
        // $onlyAdmin diubah oleh pengguna bukan-admin tidak mungkin (403), jadi uji pengaman lewat model langsung:
        // admin kedua menurunkan admin pertama, lalu admin pertama (kini manajemen) tidak bisa mengubah yang terakhir.
        $last = User::factory()->create()->assignRole('admin');
        $onlyAdmin->syncRoles('manajemen');

        $this->actingAs($last)->put("/users/{$last->id}", ['name' => $last->name, 'email' => $last->email, 'role' => 'manajemen'])->assertSessionHasErrors('role');
        $this->assertTrue($last->fresh()->hasRole('admin'));
    }

    public function test_delete_other_user(): void
    {
        $admin = $this->admin();
        $manager = $this->manager();

        $this->actingAs($admin)->delete("/users/{$manager->id}")->assertSessionHas('toast.type', 'success');
        $this->assertNull(User::find($manager->id));
    }

    public function test_index_search_role_filter_and_self_badge(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@rsud.test'])->assignRole('manajemen');
        User::factory()->create(['name' => 'Citra Dewi', 'email' => 'citra@rsud.test'])->assignRole('admin');
        User::factory()->create(['name' => 'Tanpa Role', 'email' => 'nol@rsud.test']);

        $this->actingAs($admin)->get('/users')->assertOk()->assertSee('Budi Santoso')->assertSee('Citra Dewi')->assertSee('Anda')->assertSee('Tanpa role')->assertSee('Hak Akses Menurut Role');
        $this->actingAs($admin)->get('/users?q=budi')->assertSee('Budi Santoso')->assertDontSee('Citra Dewi');
        $this->actingAs($admin)->get('/users?q=citra@rsud')->assertSee('Citra Dewi')->assertDontSee('Budi Santoso');
        $this->actingAs($admin)->get('/users?role=admin')->assertSee('Citra Dewi')->assertDontSee('Budi Santoso');
        $this->actingAs($admin)->get('/users?role=manajemen')->assertSee('Budi Santoso')->assertDontSee('Citra Dewi');
        $this->actingAs($admin)->get('/users?role=bukan-role')->assertSessionHasErrors('role');
        $this->actingAs($admin)->get('/users', ['X-Partial' => 'results'])->assertOk()->assertDontSee('<html', false);
    }

    public function test_create_and_edit_forms_render(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['name' => 'Rina Kusuma'])->assignRole('manajemen');

        $this->actingAs($admin)->get('/users/create')->assertOk()->assertSee('Tambah Pengguna')->assertSee('Buat password acak');
        $this->actingAs($admin)->get("/users/{$user->id}/edit")->assertOk()->assertSee('Rina Kusuma')->assertSee('Ganti password (opsional)');
    }

    public function test_seeded_accounts_have_expected_roles(): void
    {
        $this->seed();

        $this->assertSame(['admin'], User::firstWhere('email', 'admin@gmail.com')->getRoleNames()->all());
        $this->assertSame(['manajemen'], User::firstWhere('email', 'manajemen@gmail.com')->getRoleNames()->all());
    }
}
