<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'username' => 'admin',
                'email' => 'admin@pkb.go.id',
                'name' => 'Supervisor UPT PKB',
                'nip_nrp' => '198501012010011001',
                'password' => Hash::make('AdminPKB#2026'),
                'role' => Role::ADMIN,
                'is_active' => true,
            ],
            [
                'username' => 'petugas1',
                'email' => 'petugas1@pkb.go.id',
                'name' => 'Budi Santoso',
                'nip_nrp' => '199204152018031002',
                'password' => Hash::make('PetugasPKB#2026'),
                'role' => Role::PETUGAS,
                'is_active' => true,
            ],
            [
                'username' => 'petugas2',
                'email' => 'petugas2@pkb.go.id',
                'name' => 'Siti Rahmawati',
                'nip_nrp' => '199508202020012004',
                'password' => Hash::make('PetugasPKB#2026'),
                'role' => Role::PETUGAS,
                'is_active' => true,
            ],
        ];

        foreach ($users as $payload) {
            User::query()->updateOrCreate(
                ['username' => $payload['username']],
                $payload
            );
        }
    }
}
