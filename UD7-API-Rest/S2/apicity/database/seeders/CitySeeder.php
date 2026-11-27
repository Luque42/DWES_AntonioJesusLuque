<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = [
            ['name' => 'Córdoba', 'population' => 326039, 'postalcode' => '14001'],
            ['name' => 'Sevilla', 'population' => 687488, 'postalcode' => '41001'],
            ['name' => 'Málaga', 'population' => 586384, 'postalcode' => '29001'],
            ['name' => 'Granada', 'population' => 230595, 'postalcode' => '18001'],
            ['name' => 'Cádiz', 'population' => 111811, 'postalcode' => '11001'],
            ['name' => 'Madrid', 'population' => 3332035, 'postalcode' => '28001'],
            ['name' => 'Barcelona', 'population' => 1660122, 'postalcode' => '08001'],
            ['name' => 'Valencia', 'population' => 807693, 'postalcode' => '46001'],
            ['name' => 'Bilbao', 'population' => 346096, 'postalcode' => '48001'],
            ['name' => 'Toledo', 'population' => 86070, 'postalcode' => '45001'],
        ];

        foreach ($cities as $city) {
            if (! City::where('name', $city['name'])->exists()) {
                City::factory()->create($city);
            }
        }
    }
}
