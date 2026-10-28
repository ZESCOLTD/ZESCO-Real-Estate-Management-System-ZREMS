<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class ProjectCostUnitSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'each' => 'One individual item',
            'lump sum' => 'One fixed-price work package',
            'm' => 'Metre',
            'm²' => 'Square metre',
            'm³' => 'Cubic metre',
            'day' => 'Day of work',
            'hour' => 'Hour of work',
            'km' => 'Kilometre',
        ] as $name => $description) {
            Unit::query()->firstOrCreate(['name' => $name], [
                'description' => $description,
                'is_active' => true,
            ]);
        }
    }
}
