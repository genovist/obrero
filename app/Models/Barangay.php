<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barangay extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'alias', 'municipality', 'sort'];

    public function label(): string
    {
        return $this->alias ? "{$this->name} ({$this->alias})" : $this->name;
    }

    public static function options()
    {
        return static::orderBy('sort')->get();
    }
}
