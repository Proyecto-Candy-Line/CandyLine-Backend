<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
{
    foreach ([
        'administrador' => 'Administrador',
        'vendedor' => 'Vendedor',
        'domiciliario' => 'Domiciliario',
    ] as $name => $description) {
        Role::firstOrCreate(
            ['name' => $name],
            ['description' => $description]
        );
    }

    User::factory()->administrator()->create([
        'name' => 'Admin',
        'email' => 'admin@gmail.com',
        'password' => '1234',
    ]);
}
}
