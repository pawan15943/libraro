<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\LibraryDirectoryService;
use Illuminate\Support\Str;

/**
 * Public, server-rendered library directory for SEO:
 * /libraries, /libraries/{city}, /libraries/{city}/{ac-library|24-hours-library},
 * /libraries/{city}/{seo_slug}. The existing /search-libraries page is unchanged.
 */
class LibraryDirectoryController extends Controller
{
    public function __construct(private LibraryDirectoryService $directory)
    {
    }

    public function index()
    {
        $cities = $this->directory->citiesForHub();
        $total = $cities->sum('count');

        $breadcrumbs = [
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Libraries', 'url' => route('libraries.index')],
        ];

        $seo = [
            'title' => 'Study Libraries Near You in India – Fees & Timings | Libraro',
            'description' => 'Find self study libraries and reading rooms in ' . $cities->count() . ' cities across India. Compare monthly fees, timings, AC and facilities, and book a seat on Libraro.',
            'canonical' => route('libraries.index'),
            'robots' => 'index, follow',
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $this->breadcrumbSchema($breadcrumbs),
                    [
                        '@type' => 'ItemList',
                        'name' => 'Study libraries by city',
                        'itemListElement' => $cities->filter(fn ($c) => $c['indexable'])->values()->map(fn ($c, $i) => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'name' => 'Study libraries in ' . $c['name'],
                            'url' => $this->directory->cityUrl($c),
                        ])->all(),
                    ],
                ],
            ],
        ];

        return view('site.libraries.index', [
            'cities' => $cities,
            'total' => $total,
            'trail' => $breadcrumbs,
            'seo' => $seo,
            'directory' => $this->directory,
        ]);
    }

    public function city(string $city)
    {
        $cityRow = $this->directory->cityBySlug($city) ?? abort(404);

        return $this->cityPage($cityRow, null);
    }

    /** /libraries/{city}/{x}: a filter page (ac-library, 24-hours-library) or a library page. */
    public function show(string $city, string $slugOrFilter)
    {
        $cityRow = $this->directory->cityBySlug($city) ?? abort(404);

        if (array_key_exists($slugOrFilter, LibraryDirectoryService::FILTERS)) {
            return $this->cityPage($cityRow, $slugOrFilter);
        }

        $branch = Branch::where('city_id', $cityRow['id'])->where('seo_slug', $slugOrFilter)->first();

        if (!$branch) {
            // An old-style slug under the new path: send it to the canonical URL.
            $old = Branch::where('city_id', $cityRow['id'])->where('slug', $slugOrFilter)->first();
            $url = $old ? $this->directory->branchUrl($old) : null;

            return $url ? redirect()->to($url, 301) : abort(404);
        }

        return app(SiteController::class)->renderLibraryDetail($branch);
    }

    private function cityPage(array $city, ?string $filter)
    {
        $allCards = $this->directory->cityCards($city);
        if ($allCards->isEmpty()) {
            abort(404); // no listed library in this city (all hidden from the directory)
        }
        $filters = $this->directory->availableFilters($allCards);

        if ($filter) {
            if (!in_array($filter, $filters, true)) {
                abort(404); // filter pages exist only with 3+ matching libraries
            }
            $cards = $this->directory->filterCards($allCards, $filter);
            $indexable = true;
        } else {
            $indexableCards = $allCards->where('indexable', true);
            $indexable = $indexableCards->count() >= LibraryDirectoryService::CITY_INDEX_MIN;
            // List only libraries that meet the index rule; fall back to all active ones
            // (page is then noindex) so a city page is never empty.
            $cards = $indexableCards->isNotEmpty() ? $indexableCards->values() : $allCards;
        }

        $fees = $this->directory->feeStats($cards);
        $acCount = $cards->where('has_ac', true)->count();
        $fullDayCount = $cards->where('is_24_hours', true)->count();

        $heading = ($filter ? LibraryDirectoryService::FILTERS[$filter]['title'] : 'Study Libraries') . ' in ' . $city['name'];
        $url = $this->directory->cityUrl($city, $filter);

        $breadcrumbs = [
            ['name' => 'Home', 'url' => url('/')],
            ['name' => 'Libraries', 'url' => route('libraries.index')],
            ['name' => $city['name'], 'url' => $this->directory->cityUrl($city)],
        ];
        if ($filter) {
            $breadcrumbs[] = ['name' => LibraryDirectoryService::FILTERS[$filter]['label'], 'url' => $url];
        }

        $faqs = $this->cityFaqs($city, $cards, $fees, $filter, $allCards);

        $descParts = [$cards->count() . ' ' . Str::plural('library', $cards->count()) . ' listed'];
        if ($fees['min']) {
            $descParts[] = 'monthly fees from ₹' . $fees['min'] . ($fees['max'] && $fees['max'] != $fees['min'] ? ' to ₹' . $fees['max'] : '');
        }
        $description = LibraryDirectoryService::fitText([
            $heading . ': ' . implode(', ', $descParts) . '. Compare timings, AC, facilities and reviews, and book a seat on Libraro.',
            $heading . ': ' . implode(', ', $descParts) . '. Compare timings and facilities, and book a seat on Libraro.',
            $heading . ': ' . implode(', ', $descParts) . '.',
        ], 155);

        $seo = [
            'title' => LibraryDirectoryService::fitText([
                $heading . ' – Fees, Timings, AC & Seats | Libraro',
                $heading . ' – Fees & Timings | Libraro',
                $heading . ' | Libraro',
            ], 60),
            'description' => $description,
            'canonical' => $url,
            'robots' => $indexable ? 'index, follow' : 'noindex, follow',
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $this->breadcrumbSchema($breadcrumbs),
                    [
                        '@type' => 'ItemList',
                        'name' => $heading,
                        'itemListElement' => $cards->values()->map(fn ($c, $i) => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'name' => $c->name,
                            'url' => $c->url,
                        ])->all(),
                    ],
                    [
                        '@type' => 'FAQPage',
                        'mainEntity' => collect($faqs)->map(fn ($f) => [
                            '@type' => 'Question',
                            'name' => $f['q'],
                            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                        ])->all(),
                    ],
                ],
            ],
        ];

        $otherCities = $this->directory->citiesForHub()
            ->filter(fn ($c) => $c['indexable'] && $c['id'] !== $city['id'])
            ->sortByDesc('count')->take(12)->sortBy('name')->values();

        return view('site.libraries.city', compact(
            'city', 'filter', 'filters', 'cards', 'fees', 'acCount', 'fullDayCount',
            'heading', 'faqs', 'seo', 'otherCities'
        ) + ['directory' => $this->directory, 'trail' => $breadcrumbs]);
    }

    /** FAQ answers are built only from the listed libraries' real data. */
    private function cityFaqs(array $city, $cards, array $fees, ?string $filter, $allCards): array
    {
        $name = $city['name'];
        $faqs = [];

        if ($fees['min']) {
            $faqs[] = [
                'q' => 'What is the monthly fee of a study library in ' . $name . '?',
                'a' => 'On Libraro, study libraries in ' . $name . ' charge from ₹' . $fees['min']
                    . ($fees['max'] && $fees['max'] != $fees['min'] ? ' to ₹' . $fees['max'] : '')
                    . ' per month' . ($fees['avg'] ? ', about ₹' . $fees['avg'] . ' on average' : '')
                    . '. The fee depends on the shift (hours per day) and facilities such as AC.',
            ];
        }

        $ac = $cards->where('has_ac', true)->pluck('name')->take(5);
        if ($ac->isNotEmpty()) {
            $faqs[] = [
                'q' => 'Which study libraries in ' . $name . ' have AC?',
                'a' => $ac->implode(', ') . ($cards->where('has_ac', true)->count() > 5 ? ' and more' : '') . ' have air conditioning.',
            ];
        }

        $full = $cards->where('is_24_hours', true)->pluck('name')->take(5);
        if ($full->isNotEmpty()) {
            $faqs[] = [
                'q' => 'Is there a 24 hours library in ' . $name . '?',
                'a' => 'Yes. ' . $full->implode(', ') . ($cards->where('is_24_hours', true)->count() > 5 ? ' and more' : '') . ' offer a 24 hour shift.',
            ];
        }

        $faqs[] = [
            'q' => 'How do I book a seat in a study library in ' . $name . '?',
            'a' => 'Open the library page on Libraro, check the shifts and fees, and tap Enquire Now or WhatsApp. The Libraro team helps you reserve a seat.',
        ];

        return $faqs;
    }

    private function breadcrumbSchema(array $breadcrumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($breadcrumbs)->values()->map(fn ($b, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $b['name'],
                'item' => $b['url'],
            ])->all(),
        ];
    }

    public function sitemap()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($this->directory->sitemapEntries() as [$loc, $lastmod]) {
            $xml .= '<url><loc>' . e($loc) . '</loc>';
            if ($lastmod) {
                $xml .= '<lastmod>' . $lastmod->toAtomString() . '</lastmod>';
            }
            $xml .= '</url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'text/xml');
    }
}
