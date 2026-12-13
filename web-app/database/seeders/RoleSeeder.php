<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /** Dua role sesuai rancangan 3.7: Admin (olah data & model) dan Manajemen (hanya membaca hasil). */
    public const ADMIN = 'admin';

    public const MANAGEMENT = 'manajemen';

    public function run(): void
    {
        foreach ([self::ADMIN, self::MANAGEMENT] as $name) {
            Role::findOrCreate($name, 'web');
        }
    }
}
