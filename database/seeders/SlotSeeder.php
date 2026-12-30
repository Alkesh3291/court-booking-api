<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\Slot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $baseDate = CarbonImmutable::now('UTC')->addDay()->startOfDay();

        $courts = Court::query()->whereIn('name', ['Court A', 'Court B', 'Court C'])->orderBy('id')->get();

        foreach ($courts as $court) {
            for ($day = 0; $day < 6; $day++) {
                foreach([9,10,11] as $hour){
                    $startTime = $baseDate->addDays($day)->setTime($hour,0);

                    Slot::create([
                        'court_id' => $court->id,
                        'start_time' => $startTime,
                        'end_time' => $startTime->addHour(),
                    ]);
                }
            }
        }
    }
}
