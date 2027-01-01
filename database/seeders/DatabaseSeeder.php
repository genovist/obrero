<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\City;
use App\Models\Trade;
use Illuminate\Database\Seeder;

/** Reference data: Victorias City's 26 barangays and the trades on Obreros. Safe to run again. */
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
        $city = City::firstOrCreate(['name' => Barangay::PILOT_CITY], ['province' => 'Negros Occidental']);
        foreach ($barangays as $i => [$name, $alias]) {
            Barangay::updateOrCreate(['name' => $name, 'municipality' => $city->name], ['city_id' => $city->id, 'alias' => $alias, 'sort' => $i]);
        }

        // license_rule: none | warn (unlicensed allowed, with warnings) | block (license required)
        // Keyed by Trade::CATEGORIES. Slugs are permanent: change a name freely, never a slug.
        $trades = [
            'build' => [
                ['carpenter', 'Carpenter', 'Panday', 'none'],
                ['mason', 'Mason', 'Mason', 'none'],
                ['construction-helper', 'Construction helper', 'Kabulig sa construction', 'none'],
                ['welder', 'Welder', 'Welder', 'none'],
                ['electrician', 'Electrician', 'Elektrisyan', 'warn'],
                ['plumber', 'Plumber', 'Tubero', 'none'],
                ['painter', 'Painter', 'Pintor', 'none'],
                ['aircon-repair', 'Aircon and appliance repair', 'Tig-ayo sang aircon kag gamit', 'none'],
                ['mechanic', 'Mechanic', 'Mekaniko', 'none'],
            ],
            'labor' => [
                ['farm-labor', 'Farm and sugarcane labor', 'Obra sa uma kag tubo', 'none'],
                ['driver', 'Driver and hauling', 'Drayber', 'block'],
                ['factory-warehouse', 'Factory and warehouse work', 'Obra sa pabrika kag bodega', 'none'],
            ],
            'service' => [
                ['caregiver', 'Caregiver', 'Tig-atipan', 'warn'],
                ['kasambahay', 'Kasambahay', 'Kabulig sa balay', 'none'],
                ['laundry', 'Laundry', 'Tiglaba', 'none'],
                ['cook', 'Cook', 'Tigluto', 'none'],
                ['food-service', 'Waiter and food service', 'Tigserbi sang pagkaon', 'none'],
                ['store-cashier', 'Store staff and cashier', 'Tigbantay sang tindahan kag kahera', 'none'],
                ['hotel-resort', 'Hotel and resort staff', 'Kabulig sa hotel kag resort', 'none'],
                ['hairdresser', 'Hairdresser and barber', 'Tiggunting sang buhok', 'none'],
                ['dressmaker', 'Dressmaker and tailor', 'Tigtahi', 'none'],
                ['tutor', 'Tutor', 'Tigtudlo', 'none'],
            ],
            'creative' => [
                ['online-freelancer', 'Online freelancer and virtual assistant', 'Freelancer sa internet', 'none'],
                ['photo-video', 'Photographer and videographer', 'Litratista kag tigkuha sang video', 'none'],
                ['graphic-artist', 'Graphic artist and sign maker', 'Tigdrowing kag tighimo sang karatula', 'none'],
                ['musician-host', 'Musician, singer and event host', 'Musikero, manugkanta kag host', 'none'],
                ['artist-crafts', 'Artist and craft maker', 'Artista kag tighimo sang craft', 'none'],
                ['errands', 'Errands and odd jobs', 'Sugo kag sari-sari nga obra', 'none'],
            ],
            'heavy' => [
                ['sanitation', 'Garbage, drainage and septic cleaning', 'Tiglimpyo sang basura, kanal kag poso negro', 'none'],
            ],
            'office' => [
                ['office-clerk', 'Office clerk and admin assistant', 'Kabulig sa opisina', 'none'],
                ['receptionist', 'Receptionist', 'Tigbaton sang bisita', 'none'],
                ['bookkeeper', 'Bookkeeper', 'Tiglista sang kwenta', 'none'],
                ['hr-payroll', 'HR and payroll assistant', 'Kabulig sa HR kag sweldo', 'none'],
                ['office-manager', 'Supervisor and office manager', 'Tigdumala', 'none'],
            ],
            'tech' => [
                ['computer-phone-repair', 'Computer and phone repair', 'Tig-ayo sang kompyuter kag selpon', 'none'],
                ['cctv-internet', 'CCTV and internet installer', 'Tigtakod sang CCTV kag internet', 'none'],
                ['it-support', 'IT support', 'Kabulig sa IT', 'none'],
                ['web-developer', 'Website and app developer', 'Tighimo sang website kag app', 'none'],
            ],
            'green' => [
                ['solar-installer', 'Solar panel installer', 'Tigtakod sang solar panel', 'warn'],
                ['gardener', 'Gardener and landscaper', 'Hardinero', 'none'],
                ['organic-farming', 'Organic farming', 'Organiko nga pagpanguma', 'none'],
                ['recycling', 'Recycling and waste sorting', 'Tigpili sang basura para i-recycle', 'none'],
            ],
        ];
        $sort = 0;
        foreach ($trades as $category => $group) {
            foreach ($group as [$slug, $name, $hil, $rule]) {
                Trade::updateOrCreate(['slug' => $slug], [
                    'name' => $name, 'name_hil' => $hil, 'category' => $category, 'license_rule' => $rule, 'sort' => $sort++,
                ]);
            }
        }
    }
}
