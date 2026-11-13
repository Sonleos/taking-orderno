<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use Illuminate\Database\Seeder;

class DeliveryZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['Centro', 1.50, 15],
            ['Norte', 2.00, 20],
            ['Este', 2.50, 25],
            ['Sur', 3.00, 30],
        ];

        foreach ($zones as [$name, $fee, $minutes]) {
            DeliveryZone::query()->updateOrCreate(
                ['name' => $name],
                [
                    'fee' => $fee,
                    'estimated_minutes' => $minutes,
                    'is_active' => true,
                ],
            );
        }
    }
}
