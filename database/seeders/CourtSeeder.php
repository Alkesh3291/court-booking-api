<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $courts = ['Court A', 'Court B', 'Court C'];

        foreach ($courts as $name) {
            Court::create(['name' => $name]);
        }
    }
}
