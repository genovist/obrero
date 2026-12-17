<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Trade;
use Illuminate\Database\Seeder;

/** Reference data: Victorias City's 26 barangays and the trades on Obrero. Safe to run again. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Source: PhilAtlas, Victorias (2020 census list). Aliases are the local names in use.
        $barangays = [
            ['Barangay I', 'Poblacion'], ['Barangay II', 'Poblacion'], ['Barangay III', 'Poblacion'],
            ['Barangay IV', 'Poblacion'], ['Barangay V', 'Poblacion'], ['Barangay VI', 'Poblacion'],
            ['Barangay VI-A', null], ['Barangay VII', 'Poblacion'], ['Barangay VIII', 'Poblacion'],
            ['Barangay IX', 'Daan Banwa'], ['Barangay X', 'Estado'], ['Barangay XI', 'Gawahon'],
            ['Barangay XII', null], ['Barangay XIII', null], ['Barangay XIV', null], ['Barangay XV', null],
            ['Barangay XV-A', null], ['Barangay XVI', null], ['Barangay XVI-A', null], ['Barangay XVII', null],
            ['Barangay XVIII', null], ['Barangay XVIII-A', null], ['Barangay XIX', null], ['Barangay XIX-A', null],
            ['Barangay XX', null], ['Barangay XXI', null],
        ];
        foreach ($barangays as $i => [$name, $alias]) {
            Barangay::updateOrCreate(['name' => $name, 'municipality' => 'Victorias City'], ['alias' => $alias, 'sort' => $i]);
        }

        // license_rule: none | warn (unlicensed allowed, with warnings) | block (license required)
        $trades = [
            ['carpenter', 'Carpenter', 'Panday', 'none'],
            ['mason', 'Mason', 'Mason', 'none'],
            ['construction-helper', 'Construction helper', 'Kabulig sa construction', 'none'],
            ['welder', 'Welder', 'Welder', 'none'],
            ['electrician', 'Electrician', 'Elektrisyan', 'warn'],
            ['plumber', 'Plumber', 'Tubero', 'none'],
            ['painter', 'Painter', 'Pintor', 'none'],
            ['aircon-repair', 'Aircon and appliance repair', 'Tig-ayo sang aircon kag gamit', 'none'],
            ['farm-labor', 'Farm and sugarcane labor', 'Obra sa uma kag tubo', 'none'],
            ['driver', 'Driver and hauling', 'Drayber', 'block'],
            ['caregiver', 'Caregiver', 'Tig-atipan', 'warn'],
            ['kasambahay', 'Kasambahay', 'Kabulig sa balay', 'none'],
        ];
        foreach ($trades as $i => [$slug, $name, $hil, $rule]) {
            Trade::updateOrCreate(['slug' => $slug], ['name' => $name, 'name_hil' => $hil, 'license_rule' => $rule, 'sort' => $i]);
        }
    }
}
