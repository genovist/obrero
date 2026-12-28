<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** One kind of work, such as Carpenter or Bookkeeper. Each belongs to one category. */
class Trade extends Model
{
    /** In display order: key => [English, Hiligaynon]. The comments give the "collar" each one covers. */
    public const CATEGORIES = [
        'build' => ['Construction and repair', 'Konstruksyon kag pagkay-o'], // blue
        'labor' => ['Farm, driving and heavy work', 'Uma, pagmaneho kag mabug-at nga obra'], // blue, black
        'service' => ['Home, care and service', 'Balay, pag-atipan kag serbisyo'], // pink
        'office' => ['Office work', 'Obra sa opisina'], // white
        'tech' => ['Computer and technical', 'Kompyuter kag teknikal'], // new, gray, purple
        'green' => ['Green jobs', 'Obra para sa kapalibutan'], // green
        'creative' => ['Freelance and creative', 'Freelance kag mamugnaon nga obra'], // no-collar
    ];

    public $timestamps = false;

    protected $fillable = ['slug', 'name', 'name_hil', 'category', 'license_rule', 'sort'];

    public static function options()
    {
        return static::orderBy('sort')->get();
    }

    /** Every trade, keyed by category in display order. */
    public static function grouped(): Collection
    {
        $trades = static::options()->groupBy('category');

        return collect(self::CATEGORIES)->map(fn ($label, $key) => $trades->get($key, collect()))->filter->isNotEmpty();
    }

    /** A filter value from <x-trade-options>: a trade id, or a category key for everything in it. */
    public function scopeMatching(Builder $q, string $filter): Builder
    {
        return array_key_exists($filter, self::CATEGORIES)
            ? $q->where('trades.category', $filter)
            : $q->where('trades.id', $filter);
    }

    /** English and Hiligaynon on one line, for places that can't stack them, like <option>. */
    public function label(): string
    {
        return $this->name === $this->name_hil ? $this->name : "{$this->name} · {$this->name_hil}";
    }

    public function needsLicense(): bool
    {
        return $this->license_rule !== 'none';
    }
}
