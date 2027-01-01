<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Super admins: the cities on Obreros. */
class CityController extends Controller
{
    public function index()
    {
        return view('admin.cities', [
            'cities' => City::withCount(['barangays', 'staff' => fn ($q) => $q->where('status', 'active')])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80|unique:cities,name',
            'province' => 'required|string|max:80',
            'barangays' => 'required|string|max:10000',
        ], ['name.unique' => 'That city is already on Obreros.']);

        $names = collect(preg_split('/\R/', $data['barangays']))->map(fn ($n) => trim($n))->filter()->unique()->values();
        if ($names->isEmpty() || $names->contains(fn ($n) => mb_strlen($n) > 120)) {
            return back()->withInput()->withErrors(['barangays' => 'Type one barangay per line.']);
        }

        $city = DB::transaction(function () use ($data, $names) {
            $city = City::create(['name' => $data['name'], 'province' => $data['province']]);
            $city->barangays()->createMany($names->map(fn ($n, $i) => ['name' => $n, 'municipality' => $city->name, 'sort' => $i])->all());

            return $city;
        });

        return redirect()->route('admin.team', $city)->with('status', $city->name.' is added. Now invite its city admin.');
    }
}
