<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            ReferenceDataSeeder::class,
        ]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@gestao.test'],
            [
                'name' => 'Administrador',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $admin->assignRole('administrador');

        $comercial = User::firstOrCreate(
            ['email' => 'comercial@gestao.test'],
            [
                'name' => 'Gestor Comercial',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $comercial->assignRole('gestor_comercial');

        $financeiro = User::firstOrCreate(
            ['email' => 'financeiro@gestao.test'],
            [
                'name' => 'Gestor Financeiro',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $financeiro->assignRole('financeiro');

        $operacional = User::firstOrCreate(
            ['email' => 'operacional@gestao.test'],
            [
                'name' => 'Técnico Operacional',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $operacional->assignRole('operacional');
    }
}