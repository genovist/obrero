<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Barangay extends Model
{
    public const PILOT_CITY = 'Victorias City';

    public $timestamps = false;

    protected $fillable = ['name', 'alias', 'municipality', 'city_id', 'sort'];

    /** Outside the pilot city the city's name is added, since many cities have a "Barangay I". */
    public function label(): string
    {
        $label = $this->alias ? "{$this->name} ({$this->alias})" : $this->name;

        return $this->municipality === self::PILOT_CITY ? $label : "{$label}, {$this->municipality}";
    }

    /** Always with the city: "Barangay XI (Gawahon), Victorias City". */
    public function place(): string
    {
        return $this->municipality === self::PILOT_CITY ? $this->label().', '.$this->municipality : $this->label();
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public static function options()
    {
        return static::orderBy('city_id')->orderBy('sort')->get();
    }
}
