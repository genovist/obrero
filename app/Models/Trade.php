<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trade extends Model
{
    public $timestamps = false;

    protected $fillable = ['slug', 'name', 'name_hil', 'license_rule', 'sort'];

    public static function options()
    {
        return static::orderBy('sort')->get();
    }

    public function needsLicense(): bool
    {
        return $this->license_rule !== 'none';
    }
}
