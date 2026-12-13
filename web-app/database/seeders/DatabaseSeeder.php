<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([RoleSeeder::class, DictionarySeeder::class, AspectSeeder::class]);

        // Akun awal. Password wajib diganti sebelum aplikasi dipakai di luar lingkungan lokal.
        $accounts = [
            ['Administrator', 'admin@gmail.com', 'password123', RoleSeeder::ADMIN],
            ['Manajemen RSUD', 'manajemen@gmail.com', 'password123', RoleSeeder::MANAGEMENT],
        ];

        foreach ($accounts as [$name, $email, $password, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now()],
            );
            $user->syncRoles($role);
        }
    }
}
