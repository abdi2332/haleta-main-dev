<?php

namespace Database\Seeders;

use Database\Seeders\Module\ModuleSeeder;
use Database\Seeders\Permission\PermissionGroupSeeder;
use Database\Seeders\Permission\PermissionSeeder;
use Database\Seeders\Role\RoleSeeder;
use Database\Seeders\User\UserSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder {
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void {
        try {
            // Always seeded
            $alwaysSeed = [
                UserSeeder::class,
                ModuleSeeder::class,
                RoleSeeder::class,

                PermissionGroupSeeder::class,
                PermissionSeeder::class,
            ];

            $this->call($alwaysSeed);
        } catch (\Throwable $e) {
            $this->command?->error('Main Module seeding failed: ' . $e->getMessage());
        }
    }
}
