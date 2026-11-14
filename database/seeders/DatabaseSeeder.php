<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $unit = Unit::firstOrCreate(
            ['code' => 'MATRIZ'],
            ['name' => 'Matriz', 'active' => true],
        );

        User::firstOrCreate(
            ['email' => 'admin@upsoluctions.com.br'],
            [
                'name' => 'UpSoluctions',
                'password' => Hash::make('P@ssw0rd'),
                'unit_id' => $unit->id,
                'role' => UserRole::ADMIN,
                'email_verified_at' => now(),
            ],
        );
    }
}
