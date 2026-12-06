<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User factory bawaan dinonaktifkan
        $this->call([
            ClusterProfileSeeder::class,
            DestinationSeeder::class,
            UserSeeder::class,
        ]);
    }
}
