<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Trade;

/** Lists the app needs for its pickers and filters. Public, like the homepage. */
class ReferenceController extends Controller
{
    public function categories()
    {
        return ['data' => Trade::grouped()->map(fn ($trades, $key) => [
            'key' => $key,
            'name' => Trade::CATEGORIES[$key][0],
            'name_hil' => Trade::CATEGORIES[$key][1],
            'open' => Trade::isOpen($key),
            'trades' => $trades->map(fn (Trade $t) => [
                'id' => $t->id,
                'slug' => $t->slug,
                'name' => $t->name,
                'name_hil' => $t->name_hil,
                'license_rule' => $t->license_rule,
            ])->values(),
        ])->values()];
    }

    public function barangays()
    {
        return ['data' => Barangay::options()->map(fn (Barangay $b) => $b->only(['id', 'name', 'alias', 'municipality']))];
    }
}
