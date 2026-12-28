<?php

namespace App\Services;

use App\Models\Branch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Public library directory (SEO): /libraries, /libraries/{city},
 * /libraries/{city}/ac-library, /libraries/{city}/24-hours-library and
 * /libraries/{city}/{seo_slug}.
 *
 * Index rule (approved): a library page is indexable only when the branch is active,
 * its library's Libraro plan is paid and active, it has an address and a city, and it
 * has at least one plan price above zero. Other active branches still open, with noindex.
 * A city page is indexable with 2+ indexable libraries; the AC / 24-hours pages exist
 * only with 3+ matching indexable libraries.
 */
class LibraryDirectoryService
{
    public const CITY_INDEX_MIN = 2;
    public const FILTER_PAGE_MIN = 3;

    /** URL segments under /libraries/{city}/ that are filter pages, not library slugs. */
    public const FILTERS = [
        'ac-library' => ['label' => 'AC', 'title' => 'AC Study Libraries'],
        '24-hours-library' => ['label' => '24 Hours', 'title' => '24 Hours Study Libraries'],
    ];

    /** features table id for "Air Conditioning (AC)". */
    public const FEATURE_AC = '2';

    private ?Collection $cityMap = null;

    private ?Collection $indexableIds = null;

    /**
     * Active branches (any library plan state) that have a city: the set that gets a
     * public page and a city.
     */
    public function activeBranchesQuery()
    {
        return Branch::query()
            ->where('branches.status', 1)
            ->whereNotNull('branches.city_id');
    }

    /**
     * Active branches that Libraro lists in the directory (show_in_directory = 1;
     * test / demo branches are set to 0). Used for every listing.
     */
    public function directoryBranchesQuery()
    {
        return $this->activeBranchesQuery()->where('branches.show_in_directory', 1);
    }

    /**
     * Library name for directory pages: a name stored in ALL CAPS becomes Title Case
     * ("SANIDHYA LIBRARY 1" -> "Sanidhya Library 1"); any other name is kept as typed.
     */
    public function libraryName(Branch $branch): string
    {
        $name = trim((string) ($branch->display_name ?: $branch->name));

        if (preg_match('/\p{L}/u', $name) && mb_strtoupper($name) === $name) {
            return Str::title(mb_strtolower($name));
        }

        return $name;
    }

    /** IDs of branches that meet the approved index rule. */
    public function indexableBranchIds(): Collection
    {
        return $this->indexableIds ??= DB::table('branches')
            ->join('libraries', 'libraries.id', '=', 'branches.library_id')
            ->whereNull('branches.deleted_at')
            ->whereNull('libraries.deleted_at')
            ->where('branches.status', 1)
            ->where('branches.show_in_directory', 1)
            ->where('libraries.is_paid', 1)
            ->where('libraries.status', 1)
            ->whereNotNull('branches.city_id')
            ->whereNotNull('branches.library_address')
            ->whereRaw("TRIM(branches.library_address) <> ''")
            ->whereExists(function ($q) {
                $q->from('plan_prices')
                    ->whereColumn('plan_prices.branch_id', 'branches.id')
                    ->whereNull('plan_prices.deleted_at')
                    ->where('plan_prices.price', '>', 0);
            })
            ->pluck('branches.id');
    }

    public function isIndexable(Branch $branch): bool
    {
        return $this->indexableBranchIds()->contains($branch->id);
    }

    /**
     * city_id => ['id', 'name', 'slug', 'state'] for every city that has an active branch.
     * The slug is the city name; when two such cities share a name, the state is appended.
     */
    public function cityMap(): Collection
    {
        if ($this->cityMap !== null) {
            return $this->cityMap;
        }

        $cities = DB::table('cities')
            ->leftJoin('states', 'states.id', '=', 'cities.state_id')
            ->whereIn('cities.id', $this->activeBranchesQuery()->select('branches.city_id'))
            ->orderBy('cities.id')
            ->get(['cities.id', 'cities.city_name', 'states.state_name']);

        $baseSlugs = $cities->map(fn ($c) => Str::slug($c->city_name));
        $dupes = $baseSlugs->duplicates()->values()->all();

        return $this->cityMap = $cities->mapWithKeys(function ($c) use ($dupes) {
            $slug = Str::slug($c->city_name);
            if (in_array($slug, $dupes, true) && $c->state_name) {
                $slug .= '-' . Str::slug($c->state_name);
            }

            return [$c->id => [
                'id' => $c->id,
                'name' => $this->displayName($c->city_name),
                'slug' => $slug,
                'state' => $c->state_name ? $this->displayName($c->state_name) : null,
            ]];
        });
    }

    public function cityBySlug(string $slug): ?array
    {
        return $this->cityMap()->first(fn ($c) => $c['slug'] === $slug);
    }

    /** "KANPUR NAGAR" -> "Kanpur Nagar" */
    public function displayName(?string $name): string
    {
        return Str::title(Str::lower(trim((string) $name)));
    }

    /**
     * The branch's clean URL name, created once (from display name / name, unique within
     * its city, never a filter segment) and then kept so the URL never changes.
     */
    public function ensureSeoSlug(Branch $branch): ?string
    {
        if (!empty($branch->seo_slug)) {
            return $branch->seo_slug;
        }
        if (empty($branch->city_id)) {
            return null;
        }

        $base = Str::slug($branch->display_name ?: $branch->name) ?: 'library-' . $branch->id;
        if (array_key_exists($base, self::FILTERS)) {
            $base .= '-' . $branch->id;
        }

        $slug = $base;
        $n = 2;
        while (DB::table('branches')->where('city_id', $branch->city_id)->where('seo_slug', $slug)->where('id', '!=', $branch->id)->exists()) {
            $slug = $base . '-' . $n++;
        }

        // Direct update: no model events and no updated_at change for a URL helper column.
        DB::table('branches')->where('id', $branch->id)->update(['seo_slug' => $slug]);
        $branch->seo_slug = $slug;

        return $slug;
    }

    /** Public URL of a branch page, or null when it has no city (then the old /{slug} page stays). */
    public function branchUrl(Branch $branch): ?string
    {
        $city = $this->cityMap()->get($branch->city_id);
        $seoSlug = $this->ensureSeoSlug($branch);

        if (!$city || !$seoSlug) {
            return null;
        }

        return route('libraries.show', ['city' => $city['slug'], 'slugOrFilter' => $seoSlug]);
    }

    public function cityUrl(array $city, ?string $filter = null): string
    {
        return $filter
            ? route('libraries.show', ['city' => $city['slug'], 'slugOrFilter' => $filter])
            : route('libraries.city', ['city' => $city['slug']]);
    }

    /**
     * Card data for branches: monthly fee range, AC, 24 hours, rating from real reviews,
     * first real photo. Nothing here is invented: a value is null when there is no data.
     */
    public function cards(Collection $branches): Collection
    {
        if ($branches->isEmpty()) {
            return collect();
        }

        $ids = $branches->pluck('id');

        $prices = DB::table('plan_prices')
            ->join('plans', 'plans.id', '=', 'plan_prices.plan_id')
            ->whereIn('plan_prices.branch_id', $ids)
            ->whereNull('plan_prices.deleted_at')
            ->where('plan_prices.price', '>', 0)
            ->where('plans.plan_id', 1)
            ->where('plans.type', 'MONTH')
            ->groupBy('plan_prices.branch_id')
            ->selectRaw('plan_prices.branch_id, MIN(plan_prices.price) AS min_price, MAX(plan_prices.price) AS max_price')
            ->get()
            ->keyBy('branch_id');

        $fullDay = DB::table('plan_types')
            ->whereIn('branch_id', $ids)
            ->whereNull('deleted_at')
            ->where('slot_hours', '>=', 24)
            ->pluck('branch_id')
            ->unique()
            ->flip();

        $ratings = DB::table('learner_feedback')
            ->whereIn('library_id', $branches->pluck('library_id')->unique())
            ->whereNull('deleted_at')
            ->whereNotNull('rating')
            ->groupBy('library_id')
            ->selectRaw('library_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count')
            ->get()
            ->keyBy('library_id');

        $indexable = $this->indexableBranchIds()->flip();

        return $branches->map(function (Branch $b) use ($prices, $fullDay, $ratings, $indexable) {
            $features = array_map('strval', (array) ($b->features ?? []));
            $images = array_values(array_filter((array) ($b->library_images ?? [])));
            $price = $prices->get($b->id);
            $rating = $ratings->get($b->library_id);

            return (object) [
                'branch' => $b,
                'name' => $this->libraryName($b),
                'address' => trim((string) $b->library_address),
                'url' => $this->branchUrl($b) ?? url($b->slug),
                'photo' => $images ? upload_url($images[0]) : null,
                'min_price' => $price ? (int) $price->min_price : null,
                'max_price' => $price ? (int) $price->max_price : null,
                'has_ac' => in_array(self::FEATURE_AC, $features, true),
                'is_24_hours' => isset($fullDay[$b->id]),
                'features' => $features,
                'rating' => $rating ? round((float) $rating->avg_rating, 1) : null,
                'review_count' => $rating ? (int) $rating->review_count : 0,
                'indexable' => isset($indexable[$b->id]),
            ];
        });
    }

    /** Indexable branches first, then the rest; each group by name. */
    public function cityCards(array $city): Collection
    {
        $branches = $this->directoryBranchesQuery()
            ->where('branches.city_id', $city['id'])
            ->get();

        return $this->cards($branches)
            ->sortBy(fn ($c) => [$c->indexable ? 0 : 1, Str::lower($c->name)])
            ->values();
    }

    public function filterCards(Collection $cards, string $filter): Collection
    {
        return $cards->filter(fn ($c) => $c->indexable && ($filter === 'ac-library' ? $c->has_ac : $c->is_24_hours))->values();
    }

    /** Filter pages worth having for a city (3+ matching indexable libraries). */
    public function availableFilters(Collection $cards): array
    {
        $out = [];
        foreach (array_keys(self::FILTERS) as $filter) {
            if ($this->filterCards($cards, $filter)->count() >= self::FILTER_PAGE_MIN) {
                $out[] = $filter;
            }
        }

        return $out;
    }

    /** Min / max / average monthly fee across the given cards (null when unknown). */
    public function feeStats(Collection $cards): array
    {
        $mins = $cards->pluck('min_price')->filter();
        $maxs = $cards->pluck('max_price')->filter();

        return [
            'min' => $mins->isNotEmpty() ? (int) $mins->min() : null,
            'max' => $maxs->isNotEmpty() ? (int) $maxs->max() : null,
            'avg' => $mins->isNotEmpty() ? (int) round($mins->avg()) : null,
        ];
    }

    /** Cities with at least one indexable library, with counts, A–Z. */
    public function citiesForHub(): Collection
    {
        $indexable = $this->indexableBranchIds();

        $counts = DB::table('branches')
            ->whereIn('id', $indexable)
            ->groupBy('city_id')
            ->selectRaw('city_id, COUNT(*) AS c')
            ->pluck('c', 'city_id');

        // Lowest real monthly fee per city (same rule as the cards: plan 1, MONTH, price > 0).
        $minFees = DB::table('plan_prices')
            ->join('plans', 'plans.id', '=', 'plan_prices.plan_id')
            ->join('branches', 'branches.id', '=', 'plan_prices.branch_id')
            ->whereIn('plan_prices.branch_id', $indexable)
            ->whereNull('plan_prices.deleted_at')
            ->where('plan_prices.price', '>', 0)
            ->where('plans.plan_id', 1)
            ->where('plans.type', 'MONTH')
            ->groupBy('branches.city_id')
            ->selectRaw('branches.city_id, MIN(plan_prices.price) AS min_fee')
            ->pluck('min_fee', 'city_id');

        return $this->cityMap()
            ->filter(fn ($c) => isset($counts[$c['id']]))
            ->map(fn ($c) => $c + [
                'count' => (int) $counts[$c['id']],
                'indexable' => $counts[$c['id']] >= self::CITY_INDEX_MIN,
                'min_fee' => isset($minFees[$c['id']]) ? (int) round($minFees[$c['id']]) : null,
            ])
            ->sortBy('name')
            ->values();
    }

    /** Other indexable libraries in the same city, for the "Nearby libraries" block. */
    public function nearbyCards(Branch $branch, int $limit = 4): Collection
    {
        $ids = $this->indexableBranchIds();

        $branches = $this->directoryBranchesQuery()
            ->where('branches.city_id', $branch->city_id)
            ->where('branches.id', '!=', $branch->id)
            ->whereIn('branches.id', $ids)
            ->orderBy('branches.id')
            ->limit($limit)
            ->get();

        return $this->cards($branches);
    }

    /** Everything that belongs in libraries-sitemap.xml: [url, lastmod|null]. */
    public function sitemapEntries(): Collection
    {
        $entries = collect([[route('libraries.index'), null]]);

        foreach ($this->citiesForHub() as $city) {
            if (!$city['indexable']) {
                continue;
            }
            $entries->push([$this->cityUrl($city), null]);

            $cards = $this->cityCards($city);
            foreach ($this->availableFilters($cards) as $filter) {
                $entries->push([$this->cityUrl($city, $filter), null]);
            }
        }

        $branches = Branch::whereIn('id', $this->indexableBranchIds())->orderBy('id')->get();
        foreach ($branches as $branch) {
            if ($url = $this->branchUrl($branch)) {
                $entries->push([$url, $branch->updated_at]);
            }
        }

        return $entries;
    }

    /**
     * SEO data for one library page: canonical, robots, title, description, image,
     * visible breadcrumbs, nearby libraries and JSON-LD (LocalBusiness + BreadcrumbList).
     * Only real data is used; a field is left out when the library has no value for it.
     */
    /**
     * First candidate that fits in $max characters (Google shows about 60 for a title and 155 for a
     * description); if none fits, the last one cut at a word boundary.
     */
    public static function fitText(array $candidates, int $max): string
    {
        foreach ($candidates as $text) {
            if (mb_strlen($text) <= $max) {
                return $text;
            }
        }

        return Str::limit((string) end($candidates), $max - 1, '…');
    }

    public function libraryPageSeo(Branch $branch, $feedback = null): array
    {
        $card = $this->cards(collect([$branch]))->first();
        $city = $this->cityMap()->get($branch->city_id);
        $url = $this->branchUrl($branch) ?? url($branch->slug);
        $name = $card->name;
        $cityName = $city['name'] ?? ($branch->city ? $this->displayName($branch->city->city_name) : null);
        $stateName = $branch->state ? $this->displayName($branch->state->state_name) : ($city['state'] ?? null);

        // Title, e.g. "Maa Kalika Library, Kota – Fees, Timings & Facilities | Libraro", shortened step by
        // step for long names so it stays within 60 characters. The city is skipped when the name has it.
        $withCity = $name . ($cityName && mb_stripos($name, $cityName) === false ? ', ' . $cityName : '');
        $title = self::fitText([
            $withCity . ' – Fees, Timings & Facilities | Libraro',
            $withCity . ' – Fees & Timings | Libraro',
            $withCity . ' | Libraro',
            $name . ' | Libraro',
        ], 60);

        $facts = [];
        if ($card->min_price) {
            $facts[] = 'monthly fees from ₹' . $card->min_price;
        }
        if ($card->has_ac) {
            $facts[] = 'AC';
        }
        if ($card->is_24_hours) {
            $facts[] = 'open 24 hours';
        }
        $seats = (int) (DB::table('hour')->where('branch_id', $branch->id)->value('seats') ?? 0);
        if ($seats > 0) {
            $facts[] = $seats . ' seats';
        }
        $factText = $facts ? ': ' . implode(', ', $facts) : '';
        $place = $cityName ? ' in ' . $cityName : '';
        $description = self::fitText([
            $name . $place . ($stateName && $cityName ? ', ' . $stateName : '') . $factText . '. See timings, facilities and reviews, and enquire or book a seat on Libraro.',
            $name . $place . $factText . '. See timings, facilities and reviews, and enquire or book a seat on Libraro.',
            $name . $place . $factText . '. See timings and facilities, and book a seat on Libraro.',
            $name . $place . $factText . '.',
        ], 155);

        // Opening hours from the branch's plan types (24 hours when any slot covers the full day).
        $hours = null;
        if ($card->is_24_hours) {
            $hours = ['opens' => '00:00', 'closes' => '23:59'];
        } else {
            // Times are "HH:MM" strings. An overnight slot (end <= start) makes a single
            // opens/closes pair wrong, so no hours are published for such a branch.
            $slots = DB::table('plan_types')->where('branch_id', $branch->id)->whereNull('deleted_at')
                ->whereNotNull('start_time')->whereNotNull('end_time')
                ->get(['start_time', 'end_time']);
            $overnight = $slots->contains(fn ($t) => $t->end_time <= $t->start_time);
            if ($slots->isNotEmpty() && !$overnight) {
                $closes = substr($slots->max('end_time'), 0, 5);
                $hours = ['opens' => substr($slots->min('start_time'), 0, 5), 'closes' => $closes === '24:00' ? '23:59' : $closes];
            }
        }

        $breadcrumbs = [['name' => 'Home', 'url' => url('/')], ['name' => 'Libraries', 'url' => route('libraries.index')]];
        if ($city) {
            $breadcrumbs[] = ['name' => $city['name'], 'url' => $this->cityUrl($city)];
        }
        $breadcrumbs[] = ['name' => $name, 'url' => $url];

        $business = array_filter([
            '@type' => 'LocalBusiness',
            '@id' => $url . '#library',
            'name' => $name,
            'url' => $url,
            'image' => $card->photo,
            'description' => $branch->description ? Str::limit(strip_tags($branch->description), 300) : null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $card->address ?: null,
                'addressLocality' => $cityName,
                'addressRegion' => $stateName,
                'postalCode' => $branch->library_zip ?: null,
                'addressCountry' => 'IN',
            ]),
            'geo' => ($branch->latitude && $branch->longitude) ? [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $branch->latitude,
                'longitude' => (float) $branch->longitude,
            ] : null,
            'openingHoursSpecification' => $hours ? [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => $hours['opens'],
                'closes' => $hours['closes'],
            ]] : null,
            'priceRange' => $card->min_price
                ? '₹' . $card->min_price . ($card->max_price && $card->max_price != $card->min_price ? '–₹' . $card->max_price : '') . ' per month'
                : null,
            'aggregateRating' => $card->review_count > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => $card->rating,
                'reviewCount' => $card->review_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
        ], fn ($v) => $v !== null && $v !== []);

        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $business,
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => collect($breadcrumbs)->values()->map(fn ($b, $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => $b['name'],
                        'item' => $b['url'],
                    ])->all(),
                ],
            ],
        ];

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $url,
            'robots' => $card->indexable ? 'index, follow' : 'noindex, follow',
            'image' => $card->photo ?? asset('public/img/og-libraro.png'),
            'schema' => $schema,
            'breadcrumbs' => $breadcrumbs,
            'city' => $city,
            'city_url' => $city ? $this->cityUrl($city) : null,
            'nearby' => $branch->city_id ? $this->nearbyCards($branch) : collect(),
        ];
    }
}
