<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user (idempotente)
        $admin = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name'     => 'Admin User',
                'username' => 'admin',
                'mobile'   => '0000000000',
                'password' => bcrypt('yuya1609'),
                'status'   => 'Active',
            ]
        );

        // Asignar rol super_admin (requiere que shield:install ya se haya ejecutado)
        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            $role = \Spatie\Permission\Models\Role::firstOrCreate([
                'name'       => 'super_admin',
                'guard_name' => 'web',
            ]);
            $admin->assignRole($role);
        }

        $this->call([
            ConfigurationSeeder::class,
            CategoryRackSupplierSeeder::class,
            MedicineSeeder::class,
            ProductSeeder::class,
            MemberSeeder::class,
        ]);
    }
}
