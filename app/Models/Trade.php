<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** One kind of work, such as Carpenter or Bookkeeper. Each belongs to one category. */
class Trade extends Model
{
    /** In display order: key => [English, Hiligaynon, "collar" colors it covers]. Only partials/job-groups shows the colors. */
    public const CATEGORIES = [
        'build' => ['Construction and repair', 'Konstruksyon kag pagkay-o', ['Blue']],
        'labor' => ['Farm, driving and heavy work', 'Uma, pagmaneho kag mabug-at nga obra', ['Blue', 'Black']],
        'service' => ['Home, care and service', 'Balay, pag-atipan kag serbisyo', ['Pink']],
        'office' => ['Office work', 'Obra sa opisina', ['White']],
        'tech' => ['Computer and technical', 'Kompyuter kag teknikal', ['New', 'Gray', 'Purple']],
        'green' => ['Green jobs', 'Obra para sa kapalibutan', ['Green']],
        'creative' => ['Freelance and creative', 'Freelance kag mamugnaon nga obra', ['No']],
    ];

    /**
     * The categories people can use now. The rest show as "Coming soon" and can't be newly chosen.
     * To open one, add its key here.
     */
    public const OPEN_CATEGORIES = ['build', 'labor', 'service'];

    /** The tag on categories that aren't open yet: [English, Hiligaynon]. */
    public const COMING_SOON = ['Coming soon', 'Sa indi madugay'];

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

    /** Only the categories that are open now: for pickers and filters. */
    public static function openGroups(): Collection
    {
        return static::grouped()->only(self::OPEN_CATEGORIES);
    }

    public static function isOpen(string $category): bool
    {
        return in_array($category, self::OPEN_CATEGORIES, true);
    }

    /** Categories still to come: key => [English, Hiligaynon, colors]. */
    public static function comingSoon(): array
    {
        return array_diff_key(self::CATEGORIES, array_flip(self::OPEN_CATEGORIES));
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('trades.category', self::OPEN_CATEGORIES);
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
