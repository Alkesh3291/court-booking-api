<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        DB::transaction(function () {
            User::factory()->create([
                'name' => 'Customer One',
                'email' => 'customer1@example.com',
                'password' => Hash::make('Demo1234'),
            ]);

            User::factory()->create([
                'name' => 'Customer Two',
                'email' => 'customer2@example.com',
                'password' => Hash::make('Demo1234'),
            ]);

            $this->call([
                CourtSeeder::class,
                SlotSeeder::class,
                BookingSeeder::class,
            ]);
        });

    }
}
