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
        $this->call([
            AdminSeeder::class,
        ]);
        
        \App\Models\SystemSetting::firstOrCreate(['key' => 'humidity_threshold'], ['value' => '35']);
        \App\Models\SystemSetting::firstOrCreate(['key' => 'default_min_stock'], ['value' => '5']);
    }
}
