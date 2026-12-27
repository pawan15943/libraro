{{--
    Footer "Popular searches": real Google searches around study libraries, each linked to the
    page that answers it (no bare keyword lists, which Google treats as keyword stuffing).
    City links come from the directory, so only cities that have an indexable page are shown.
--}}
@php
    // Only names and slugs are cached; URLs are built per request so they always use the current host.
    $popularCities = \Illuminate\Support\Facades\Cache::remember('footer_popular_city_slugs', 21600, function () {
        try {
            return app(\App\Services\LibraryDirectoryService::class)->citiesForHub()
                ->where('indexable', true)
                ->sortByDesc('count')
                ->take(8)
                ->map(fn ($c) => ['name' => $c['name'], 'slug' => $c['slug']])
                ->values()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    });
    $blog = fn ($slug) => route('blog-detail', ['slug' => $slug]);
    $popularGroups = [
        'For library owners' => [
            ['Library management software', url('/')],
            ['Top 5 library management software in India', $blog('best-library-software-india-2026')],
            ['Library management software free', $blog('indias-best-free-library-management-software')],
            ['Library software for small libraries', $blog('best-library-management-system-for-small-libraries-complete-guide-2026')],
            ['Study library software', $blog('study-library-software-complete-guide-to-smart-library-management-2026')],
            ['Library seat booking app', $blog('why-a-library-seat-booking-software-is-necessary-for-every-library')],
            ['Library seat management system', $blog('best-seat-management-system-for-library-complete-guide-2026')],
            ['Library attendance system', $blog('library-student-tracking-system-smart-way-to-track-students-in-real-time-2026-guide')],
            ['Library automation software', $blog('library-automation-software-india-future-of-smart-libraries-complete-guide-2026')],
            ['What is a library management system', $blog('library-management-system-in-india')],
        ],
        'Start and run a library' => [
            ['Library business plan', $blog('top-library-business-ideas-in-india-start-grow-fast-2026-guide')],
            ['How to open a digital library', $blog('digital-library-system-in-india-complete-setup-guide-2026')],
            ['How to manage a study library', $blog('how-to-manage-a-study-library-step-by-step-guide-for-owners-2026')],
            ['Library management software in India', $blog('library-management-software-in-india-2026-complete-guide-for-smart-libraries')],
        ],
    ];
    $studentLinks = [['Study library near me', route('libraries.index')]];
    foreach ($popularCities as $c) {
        $studentLinks[] = ['Study library in ' . $c['name'], route('libraries.city', ['city' => $c['slug']])];
    }
    $popularGroups['For students'] = $studentLinks;
@endphp
<nav class="footer-popular" aria-label="Popular searches">
    <h2 class="footer-popular-title">Popular searches</h2>
    @foreach ($popularGroups as $groupName => $links)
        <p class="footer-popular-row">
            <span class="footer-popular-group">{{ $groupName }}:</span>
            @foreach ($links as [$label, $href])
                <a href="{{ $href }}">{{ $label }}</a>@if (! $loop->last)<span class="footer-popular-sep" aria-hidden="true"> · </span>@endif
            @endforeach
        </p>
    @endforeach
</nav>
