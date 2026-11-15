<?php

namespace Database\Seeders;

use App\Models\User;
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
        User::firstOrCreate(
            ['phone' => '0599000001'],
            ['name' => 'مدير النظام', 'password' => bcrypt('admin123'), 'role' => 'admin']
        );

        User::firstOrCreate(
            ['phone' => '0599000002'],
            ['name' => 'موظف تجريبي', 'password' => bcrypt('123456'), 'role' => 'employee']
        );

        $this->call(SettingsSeeder::class);
        $this->call(TestDataSeeder::class);
    }
}
