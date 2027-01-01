<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Branch;
use App\Models\Category;
use App\Models\City;
use App\Models\DemoRequest;
use App\Models\Feedback;
use App\Models\Hour;
use App\Models\Inquiry;
use App\Models\Learner;
use App\Models\LearnerFeedback;
use App\Models\Library;
use App\Models\LibraryEnquiry;
use App\Models\Page;
use App\Models\PlanPrice;
use App\Models\PlanType;
use App\Models\Seat;
use App\Models\Setting;
use App\Models\Subscription;
use App\Services\LibraryDirectoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use DB;
use Illuminate\Support\Facades\Mail;
use Auth;
class SiteController extends Controller
{
    public function aboutUs()
    {
        return view('site.about-us');
    }
    public function blog(Request $request)
    {
        $query = Blog::published();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('page_title', 'like', "%{$search}%")
                  ->orWhere('page_content', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            // Include every category with the same display name (the same name was
            // saved more than once, e.g. "Library Management" and "👉 Library Management").
            $picked = Category::find((int) $request->category);
            $catIds = $picked
                ? Category::all()->filter(fn ($c) => mb_strtolower($c->display_name) === mb_strtolower($picked->display_name))->pluck('id')->all()
                : [(int) $request->category];
            $query->where(function($q) use ($catIds) {
                foreach ($catIds as $catId) {
                    $q->orWhereJsonContains('categories_id', (int) $catId)
                      ->orWhereJsonContains('categories_id', (string) $catId);
                }
            });
        }

        if ($request->filled('tag')) {
            $tag = $request->tag;
            $query->where('tags', 'like', "%{$tag}%");
        }

        $filtering = $request->filled('search') || $request->filled('category') || $request->filled('tag');

        // Featured post only on the unfiltered listing; it is then left out of the grid
        // so the same article is not shown twice.
        $featuredBlog = $filtering ? null : Blog::published()->featured()->latest('published_at')->first();
        if ($featuredBlog) {
            $query->where('id', '!=', $featuredBlog->id);
        }

        $data = $query->latest('published_at')->paginate(9)->withQueryString();

        // SEO: a page number past the last page is a real 404, not an empty 200 page.
        if ($data->currentPage() > 1 && $data->currentPage() > $data->lastPage()) {
            abort(404);
        }
        $categories = Category::all();

        // Category chips: only categories that have at least one published post,
        // de-duplicated by their display name.
        $published = Blog::published()->get(['id', 'categories_id']);
        $usedIds = $published->flatMap(function ($b) {
            $ids = is_array($b->categories_id) ? $b->categories_id : (json_decode($b->categories_id, true) ?? []);
            return array_map('intval', (array) $ids);
        })->countBy();
        $chipCategories = $categories
            ->filter(fn ($c) => isset($usedIds[$c->id]) && $c->display_name !== '')
            ->unique(fn ($c) => mb_strtolower($c->display_name))
            ->values();
        $popularBlogs = Blog::published()->orderBy('views_count', 'desc')->take(5)->get();

        return view('site.blog', compact('data', 'featuredBlog', 'categories', 'popularBlogs', 'chipCategories', 'filtering'));
    }
    public function contactUs()
    {
        return view('site.contact-us');
    }
    public function privacyPolicy()
    {
        return view('site.privacy-policy');
    }
    public function termAndCondition()
    {
        return view('site.term-and-condition');
    }
    public function refundPolicy()
    {
        return view('site.refund-policy');
    }
    public function learnerDeleteAccount()
    {
        return view('site.delete-account-learner');
    }
    public function libraryDeleteAccount()
    {
        return view('site.delete-account-library');
    }
    public function deleteAccount(Request $request)
    {
        $type = strtolower((string) $request->get('type', 'learner'));
        if ($type === 'library') {
            return view('site.delete-account-library');
        }
        return view('site.delete-account-learner');
    }
    public function home()
    {
        $happy_customers = $this->happyCustomers();
        $subscriptions = Subscription::with('permissions')->get();
        $premiumSub = Subscription::orderBy('id', 'DESC')->first();
        $features=DB::table('subscription_plan_features')->where('feature_status',1)->get();
        return view('site.home', compact('subscriptions', 'premiumSub', 'happy_customers','features'));
    }
    /** Library IDs whose feedback is never shown as a public testimonial (test/internal accounts). */
    private const TESTIMONIAL_HIDDEN_LIBRARY_IDS = [1, 316, 321];

    /**
     * Testimonials for the shared "What Our Happy Customers Say" carousel
     * (home + Find My Library). One row per review: only the library's first
     * branch is joined, so multi-branch libraries are not repeated.
     */
    private function happyCustomers()
    {
        return Feedback::withoutGlobalScopes()
            ->leftJoin('libraries', 'feedback.library_id', '=', 'libraries.id')
            ->leftJoin('branches', function($join) {
                $join->on('libraries.id', '=', 'branches.library_id')
                     ->whereRaw('branches.id = (SELECT MIN(id) FROM branches WHERE branches.library_id = libraries.id)');
            })
            ->leftJoin('cities', 'cities.id', '=', 'branches.city_id')
            ->where('feedback.rating', '>=', 4)
            ->whereNotNull('feedback.description')
            // Internal/test libraries: their reviews are hidden from the public carousel (rows kept in DB).
            ->whereNotIn('feedback.library_id', self::TESTIMONIAL_HIDDEN_LIBRARY_IDS)
            ->select('libraries.library_owner', 'libraries.library_name', 'libraries.created_at', 'feedback.*', 'cities.city_name')
            ->orderBy('feedback.id', 'desc')
            ->get();
    }

    public function searchLibrary()
    {
        $cities = City::whereHas('branches')->pluck('city_name', 'id');
        $topLibraries = Library::take(5)->get();
        $library_count = Library::count();
        $learner_counter = Learner::count();
        $city_count = City::count();
        $feedback_count = Feedback::count();
        $happy_customers = $this->happyCustomers();

        $directory = app(LibraryDirectoryService::class);
        $directoryCities = $directory->citiesForHub();

        // SEO: this interactive search duplicates the /libraries directory, so it is kept for users but not indexed.
        $meta_title = 'Search Study Libraries Near You | Libraro';
        $meta_description = 'Search study libraries, reading rooms and self-study centres near you by city or name, and compare fees, timings and facilities on Libraro.';
        $meta_robots = 'noindex, follow';

        return view('site.library-directory', compact('cities', 'topLibraries', 'learner_counter', 'library_count', 'city_count', 'happy_customers', 'feedback_count', 'directoryCities', 'directory', 'meta_title', 'meta_description', 'meta_robots'));
    }
    public function listPage()
    {
        $pages = Page::all();
        return view('administrator.indexpage', compact('pages'));
    }

    public function createpage()
    {
        return view('administrator.createpage');
    }
    public function editPage($id)
    {

        $page = Page::findOrFail($id);

        return view('administrator.createpage', compact('page'));
    }
    public function pageStore(Request $request, $id = null)
    {
        // Validation
        $data = $request->validate([
            'page_title' => 'required|string|max:255',
            'page_slug' => 'required|string|max:255|unique:pages,page_slug,' . $id,
            'page_content' => 'required|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keyword' => 'nullable|string',
            'meta_og' => 'nullable|string',
            'route' => 'nullable|string',
            'page_schema' => 'nullable',
        ]);

        // If $id exists, update the existing page
        if ($id) {
            $page = Page::findOrFail($id); // Find the page by ID, or fail if not found
            $page->update($data);
            $message = 'Page updated successfully!';
        } else {
            // If $id does not exist, create a new page
            Page::create($data);
            $message = 'Page created successfully!';
        }

        // Redirect or return with success message
        return redirect()->route('page')->with('success', $message);
    }

    public function createBlog()
    {
        $categories = Category::all();
        return view('administrator.addBlog', compact('categories'));
    }

    public function editBlog($id)
    {
        $categories = Category::all();
        $data = Blog::findOrFail($id);

        return view('administrator.addBlog', compact('data', 'categories'));
    }

    public function blogStore(Request $request, $id = null)
    {
        $data = $request->validate([
            'page_title'       => 'required|string|max:255',
            'page_slug'        => 'required|string|max:255|unique:blogs,page_slug,' . $id,
            'page_content'     => 'required|string',
            'excerpt'          => 'nullable|string|max:1000',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keyword'     => 'nullable|string|max:500',
            'meta_og'          => 'nullable|string',
            'canonical_url'    => 'nullable|url|max:255',
            'meta_robots'      => 'nullable|string|max:100',
            'focus_keyword'    => 'nullable|string|max:255',
            'schema_type'      => 'nullable|string|max:100',
            'author_name'      => 'nullable|string|max:255',
            'status'           => 'required|in:published,draft,scheduled',
            'published_at'     => 'nullable|required_if:status,scheduled|date',
            'is_featured'      => 'nullable|boolean',
            'image_alt'        => 'nullable|string|max:255',
            'header_image'     => $id ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072' : 'required|image|mimes:jpg,jpeg,png,webp|max:3072',
            'categories_id'    => 'nullable|array',
            'categories_id.*'  => 'nullable|integer|exists:categories,id',
        ], [
            'published_at.required_if' => 'Choose the date and time the post should go live.',
        ]);

        $data['is_featured'] = $request->has('is_featured') ? 1 : 0;
        $data['author_name'] = $request->author_name ?: 'Libraro Team';
        $data['meta_robots'] = $request->meta_robots ?: 'index, follow';
        $data['schema_type'] = $request->schema_type ?: 'BlogPosting';

        // Auto-calculate reading time
        $data['reading_time'] = Blog::calculateReadingTime($request->page_content);

        // Handle publication timestamp
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        // Handle categories array from select or tagify
        $categoryIds = $request->categories_id ?? [];
        if ($request->categories) {
            $categoriesDecoded = json_decode($request->categories, true);
            if (is_array($categoriesDecoded)) {
                foreach ($categoriesDecoded as $catItem) {
                    if (isset($catItem['value'])) {
                        $catModel = Category::firstOrCreate(['name' => trim($catItem['value'])]);
                        if (!in_array($catModel->id, $categoryIds)) {
                            $categoryIds[] = $catModel->id;
                        }
                    }
                }
            }
        }
        $data['categories_id'] = json_encode(array_map('intval', $categoryIds));

        // Handle tags array
        $tags = [];
        if ($request->tags) {
            $decodedTags = json_decode($request->tags, true);
            if (is_array($decodedTags)) {
                foreach ($decodedTags as $tagItem) {
                    if (isset($tagItem['value'])) {
                        $tags[] = trim($tagItem['value']);
                    }
                }
            } else if (is_string($request->tags)) {
                $tags = array_map('trim', explode(',', $request->tags));
            }
        }
        $data['tags'] = json_encode($tags);

        // Handle header image upload
        if ($request->hasFile('header_image')) {
            $header_image = $request->file('header_image');
            $imageName = "header_image_" . time() . '.' . $header_image->getClientOriginalExtension();
            $header_image->move(public_path('uploads'), $imageName);
            $data['header_image'] = 'uploads/' . $imageName;
        }

        // Save or update
        $blog = $id ? Blog::findOrFail($id) : new Blog();
        $blog->fill($data);
        $blog->save();

        $message = $id ? 'Blog updated successfully with SEO settings!' : 'Blog created successfully with SEO settings!';
        if ($blog->live_status === 'scheduled') {
            $message = 'Post saved. It goes live by itself on ' . $blog->published_at->format('d M Y, h:i A') . '.';
        }
        return redirect()->route('blogs')->with('success', $message);
    }

    public function blogDestroy($id)
    {
        $blog = Blog::findOrFail($id);
        $this->keepDeletedCopy('blog', $blog);
        $blog->delete();

        return redirect()->route('blogs')->with('success', 'Post "' . $blog->page_title . '" deleted.');
    }

    public function pageDestroy($id)
    {
        $page = Page::findOrFail($id);
        $this->keepDeletedCopy('page', $page);
        $page->delete();

        return redirect()->route('page')->with('success', 'Page "' . $page->page_title . '" deleted.');
    }

    public function videoDestroy($id)
    {
        $video = Setting::findOrFail($id);
        $file = basename((string) $video->video);
        $this->keepDeletedCopy('video', $video);
        $video->delete();

        if ($file !== '' && ! Setting::where('video', $video->video)->exists() && is_file(public_path('uploade/' . $file))) {
            @unlink(public_path('uploade/' . $file));
        }

        return redirect()->route('videos.index')->with('success', 'Video "' . ($video->video_titel ?: 'Untitled video') . '" deleted.');
    }

    /** Deletes are permanent: keep the row as JSON in storage/app/deleted-content so a mistake can be undone by hand. */
    private function keepDeletedCopy(string $kind, $row): void
    {
        $saved = \Illuminate\Support\Facades\Storage::disk('local')->put(
            "deleted-content/{$kind}-{$row->id}-" . now()->format('Ymd-His') . '.json',
            json_encode($row->getAttributes(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
        );
        abort_unless($saved, 500, 'Could not keep a backup copy, so nothing was deleted.');
    }

    public function listBlog()
    {
        $blogs = Blog::latest()->get();
        return view('administrator.indexblog', compact('blogs'));
    }

    public function demoRequestStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'mobile_number' => 'required|digits:10',
            'email' => 'required|email',
            'preferred_date' => 'required|date',
            'preferred_time' => 'nullable|string',
            'terms' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DemoRequest::create([
            'full_name' => $request->full_name,
            'mobile_number' => $request->mobile_number,
            'email' => $request->email,
            'preferred_date' => $request->preferred_date,
            'preferred_time' => $request->preferred_time
        ]);
        return response()->json([
            'status' => 'success',
            'message' => 'Request stored successfully!'
        ]);
    }

    public function Inquerystore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:15',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:1000',
            'terms' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        unset($data['terms']);

        Inquiry::create($data);
        return response()->json([
            'status' => 'success',
            'message' => 'Inquiry submitted successfully!'
        ]);
    }

    public function demoRequest()
    {
        $data = DemoRequest::get();
        return view('administrator.demoRequest', compact('data'));
    }

    public function inqueryShow()
    {
        $data = Inquiry::get();
        return view('administrator.inquery', compact('data'));
    }

    public function storeSelectedPlan(Request $request)
    {
        session([
            'selected_plan_id' => $request->plan_id,
            'selected_plan_mode' => $request->plan_mode
        ]);

        return response()->json(['success' => true]);
    }

    /** Blog posts merged into another post: old slug => new slug (301). */
    private const MERGED_BLOGS = [
        'top-study-library-software-for-owners-complete-guide-to-smart-library-' => 'study-library-software-complete-guide-to-smart-library-management-2026',
    ];

    public function blogDetail($slug)
    {
        if (isset(self::MERGED_BLOGS[$slug])) {
            return redirect()->route('blog-detail', ['slug' => self::MERGED_BLOGS[$slug]], 301);
        }

        $data = Blog::published()->where('page_slug', $slug)->first();
        if (!$data) {
            // Allow draft preview if admin is logged in
            if (Auth::guard('web')->check()) {
                $data = Blog::where('page_slug', $slug)->firstOrFail();
            } else {
                abort(404);
            }
        }

        // Increment views count without touching updated_at, so the sitemap's
        // <lastmod> only changes when the post itself is edited.
        $data->timestamps = false;
        $data->increment('views_count');
        $data->timestamps = true;

        $tagsArray = $data->tags_array;
        $categories = $data->categories_models;

        $categoryIds = is_array($data->categories_id) ? $data->categories_id : (json_decode($data->categories_id, true) ?? []);
        $relatedBlogs = Blog::published()
            ->where('id', '!=', $data->id)
            ->where(function($q) use ($categoryIds) {
                foreach ($categoryIds as $catId) {
                    $q->orWhereJsonContains('categories_id', (int)$catId)
                      ->orWhereJsonContains('categories_id', (string)$catId);
                }
            })
            ->take(8)
            ->get();

        if ($relatedBlogs->isEmpty()) {
            $relatedBlogs = Blog::published()->where('id', '!=', $data->id)->latest('published_at')->take(8)->get();
        }

        $popularBlogs = Blog::published()->where('id', '!=', $data->id)->orderBy('views_count', 'desc')->take(5)->get();
        $allCategories = Category::all();

        $jsonLdSchema = $data->json_ld_schema;

        return view('site.blog-details', compact('data', 'categories', 'tagsArray', 'relatedBlogs', 'popularBlogs', 'allCategories', 'jsonLdSchema'));
    }

    public function robotsTxt()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /administrator/',
            'Disallow: /learner/',
            'Disallow: /storage/',
            'Disallow: /vendor/',
            '',
            'Sitemap: ' . route('sitemap.index'),
        ];

        return response(implode("\n", $lines) . "\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemapIndex()
    {
        $sitemaps = [route('sitemap.pages'), route('sitemap.libraries'), route('blog.sitemap')];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($sitemaps as $loc) {
            $xml .= '<sitemap><loc>' . e($loc) . '</loc></sitemap>';
        }
        $xml .= '</sitemapindex>';

        return response($xml, 200)->header('Content-Type', 'text/xml');
    }

    public function pagesSitemap()
    {
        $pages = [
            ['/', 'weekly', '1.0'],
            ['about-us', 'monthly', '0.6'],
            ['contact-us', 'monthly', '0.6'],
            ['privacy-policy', 'yearly', '0.3'],
            ['term-and-condition', 'yearly', '0.3'],
            ['refund-policy', 'yearly', '0.3'],
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($pages as [$name, $changefreq, $priority]) {
            $xml .= '<url>';
            $xml .= '<loc>' . e(route($name)) . '</loc>';
            $xml .= '<changefreq>' . $changefreq . '</changefreq>';
            $xml .= '<priority>' . $priority . '</priority>';
            $xml .= '</url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'text/xml');
    }

    public function blogSitemap()
    {
        $blogs = Blog::published()->latest('published_at')->get();
        
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $xml .= '<url>';
        $xml .= '<loc>' . route('blog') . '</loc>';
        $xml .= '<changefreq>daily</changefreq>';
        $xml .= '<priority>0.8</priority>';
        $xml .= '</url>';

        foreach ($blogs as $blog) {
            $xml .= '<url>';
            $xml .= '<loc>' . route('blog-detail', ['slug' => $blog->page_slug]) . '</loc>';
            $xml .= '<lastmod>' . ($blog->updated_at ? $blog->updated_at->toAtomString() : now()->toAtomString()) . '</lastmod>';
            $xml .= '<changefreq>weekly</changefreq>';
            $xml .= '<priority>0.7</priority>';
            $xml .= '</url>';
        }

        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'text/xml');
    }
    // public function getLibrariesLocations()
    // {

    //     $libraries = Library::join('branches','libraries.id','=','branches.library_id')->whereNotNull('latitude')
    //                         ->whereNotNull('longitude')
    //                         ->select('branches.name as library_name', 'latitude', 'longitude', 'library_address')
    //                         ->get();

    //     return response()->json($libraries);
    // }

    public function getLibrariesLocations()
    {
        $cityCoords = [
            'KOTA' => [25.18, 75.83], 'JAIPUR' => [26.91, 75.78], 'SHAMLI' => [29.45, 77.31], 'PATNA' => [25.59, 85.13],
            'INDORE' => [22.71, 75.85], 'AJMER' => [26.44, 74.63], 'KANPUR NAGAR' => [26.44, 80.33], 'KANPUR DEHAT' => [26.44, 80.05],
            'MEERUT' => [28.98, 77.70], 'UDAIPUR' => [24.58, 73.71], 'BIKANER' => [28.02, 73.31], 'BUNDI' => [25.44, 75.64],
            'GHAZIABAD' => [28.66, 77.45], 'ALWAR' => [27.55, 76.63], 'SAWAI MADHOPUR' => [25.99, 76.35], 'BHARATPUR' => [27.21, 77.48],
            'BALLIA' => [25.76, 84.14], 'CHURU' => [28.29, 74.96], 'SANT KABIR NAGAR' => [26.78, 83.03], 'BIJNOR' => [29.37, 78.13],
            'SITAPUR' => [27.56, 80.68], 'FATEHPUR' => [25.92, 80.81], 'JHUNJHUNUN' => [28.12, 75.39], 'PALI' => [25.77, 73.32],
            'LUCKNOW' => [26.84, 80.94], 'CHANDIGARH' => [30.73, 76.77], 'BHILWARA' => [25.34, 74.63], 'AGRA' => [27.17, 78.00],
            'HISAR' => [29.14, 75.72], 'RANCHI' => [23.34, 85.30], 'BHOPAL' => [23.25, 77.41], 'JODHPUR' => [26.23, 73.02],
            'DEORIA' => [26.50, 83.77], 'JAMSHEDPUR' => [22.80, 86.20], 'GAUTAM BUDDHA NAGAR' => [28.53, 77.39], 'DHAMTARI' => [20.70, 81.54],
            'DUNGARPUR' => [23.83, 73.71], 'HANUMANGARH' => [29.58, 74.32], 'JALOR' => [25.34, 72.61], 'SIROHI' => [24.88, 72.86],
            'KUSHINAGAR' => [26.74, 83.88], 'PILIBHIT' => [28.62, 79.80], 'PRATAPGARH' => [25.89, 81.99], 'SULTANPUR' => [26.26, 82.07],
            'MANDSAUR' => [24.07, 75.06], 'PURI' => [19.81, 85.83], 'GHAZIPUR' => [25.58, 83.57], 'KANGRA' => [32.09, 76.26],
            'BETUL' => [21.90, 77.90], 'BHADOHI' => [25.39, 82.57], 'BARA BANKI' => [26.92, 81.19], 'BARAN' => [25.10, 76.51],
            'RAJSAMAND' => [25.07, 73.88], 'MUZAFFARNAGAR' => [29.47, 77.70], 'PITAMPURA' => [28.70, 77.13], 'DELHI' => [28.61, 77.20],
        ];

        $branches = DB::table('branches as b')
            ->join('libraries as l', 'l.id', '=', 'b.library_id')
            ->leftJoin('cities as c', 'c.id', '=', 'b.city_id')
            ->where('b.is_profile', 1)
            ->whereNull('b.deleted_at')
            ->whereNull('l.deleted_at')
            ->select('b.id', 'b.name as library_name', 'b.display_name', 'b.library_address', 'b.latitude', 'b.longitude', 'b.slug', 'c.city_name')
            ->get();

        $results = [];
        foreach ($branches as $branch) {
            $lat = is_numeric($branch->latitude) ? (float)$branch->latitude : null;
            $lng = is_numeric($branch->longitude) ? (float)$branch->longitude : null;

            // Handle swapped coordinates
            if ($lat !== null && $lng !== null && $lat > 60 && $lat < 98 && $lng > 8 && $lng < 40) {
                $temp = $lat;
                $lat = $lng;
                $lng = $temp;
            }

            // Check if coordinates fall within Indian bounds (8 to 38 N, 68 to 98 E)
            $isValid = ($lat !== null && $lng !== null && $lat >= 8.0 && $lat <= 38.0 && $lng >= 68.0 && $lng <= 98.0);

            if (!$isValid && !empty($branch->city_name)) {
                $cityName = strtoupper(trim($branch->city_name));
                if (isset($cityCoords[$cityName])) {
                    // Unique reproducible offset based on branch id so markers don't overlap completely
                    $jitterLat = (($branch->id * 17) % 11 - 5) * 0.007;
                    $jitterLng = (($branch->id * 23) % 11 - 5) * 0.007;
                    $lat = $cityCoords[$cityName][0] + $jitterLat;
                    $lng = $cityCoords[$cityName][1] + $jitterLng;
                    $isValid = true;
                }
            }

            if ($isValid) {
                $results[] = [
                    'id' => $branch->id,
                    'library_name' => $branch->display_name ?: $branch->library_name,
                    'library_address' => $branch->library_address ?: ($branch->city_name ?? 'India'),
                    'slug' => $branch->slug,
                    'latitude' => round($lat, 6),
                    'longitude' => round($lng, 6),
                ];
            }
        }

        return response()->json($results);
    }

    public function libraryDetail($slug)
    {
        $library = Branch::where('slug', $slug)->first();

        if (empty($library)) {
            // Real 404 status (was a 200 "soft 404" that search engines index as thin content)
            abort(404);
        }

        // SEO: the library page now lives at /libraries/{city}/{name}; old links 301 there.
        $url = app(LibraryDirectoryService::class)->branchUrl($library);
        if ($url) {
            return redirect()->to($url, 301);
        }

        return $this->renderLibraryDetail($library);
    }

    /**
     * The public library page (same data and view as before), plus the SEO data:
     * canonical, robots, title/description, LocalBusiness + breadcrumb schema and
     * nearby libraries.
     */
    public function renderLibraryDetail(Branch $library)
    {
        $library->loadMissing('state', 'city', 'library.subscription', 'library');
        $features = DB::table('features')->whereNull('deleted_at')->get();

        $our_package = PlanPrice::withoutGlobalScopes()->leftJoin('plan_types', 'plan_prices.plan_type_id', '=', 'plan_types.id')
            ->leftJoin('plans', 'plan_prices.plan_id', '=', 'plans.id')
            ->select(
                'plans.name as plan_name',
                'plan_types.name as plan_type_name',
                'plan_types.start_time',
                'plan_types.end_time',
                'plan_types.slot_hours',
                'plan_prices.price',
                'plans.plan_id'
            )
            ->where('plan_prices.branch_id', $library->id)
            ->where('plans.plan_id', 1)
            ->get();

        $total_seat = Hour::withoutGlobalScopes()->where('branch_id', $library->id)->value('seats') ?? 0;

        $operating = PlanType::withoutGlobalScopes()->where('branch_id', $library->id)->where('day_type_id', 1)->select('start_time', 'end_time')->first();

        $learnerFeedback = LearnerFeedback::where('library_id', $library->library_id)->with(['learner'])->get();
        $libraryplantype = PlanType::withoutGlobalScopes()->where('branch_id', $library->id)->pluck('name', 'id');

        $seo = app(LibraryDirectoryService::class)->libraryPageSeo($library, $learnerFeedback);

        return view('site.library-details', compact('library', 'features', 'our_package', 'total_seat', 'operating', 'learnerFeedback', 'libraryplantype', 'seo'));
    }

    public function reviewstore(Request $request)
    {

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'comments' => 'required|string',
            'library_id' => 'required',
        ]);

        LearnerFeedback::create($validatedData);
        return response()->json([
            'status' => 'success',
            'message' => 'Review submitted successfully!'
        ]);
    }

    public function libraryInquerystore(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:15',
            'enquiry' => 'required|string|max:1000',
            'shift_time' => 'nullable',
            'branch_id' => 'required',

        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        LibraryEnquiry::create($data);
        return response()->json([
            'status' => 'success',
            'message' => 'Inquiry submitted successfully!'
        ]);
    }

    public function videoIndex()
    {
        $videos = Setting::latest()->get();
        return view('administrator.video-upload', compact('videos'));
    }

    public function videoStore(Request $request)
    {
        
        $data = $request->validate([
            'video_titel' => 'required|string|max:255',
            'youtube_link' => 'nullable|required_without:video|url|max:255',
            'video' => 'nullable|mimes:mp4,mov,avi,wmv|max:51200', // 50MB max
        ], [
            'video_titel.required' => 'Enter the video title.',
            'youtube_link.required_without' => 'Paste a YouTube link or choose a video file.',
            'youtube_link.url' => 'Paste a full link, for example https://youtu.be/...',
            'video.mimes' => 'The video must be an MP4, MOV, AVI or WMV file.',
            'video.max' => 'The video must be 50 MB or smaller.',
        ]);

        if ($request->hasFile('video')) {
            $videio = $request->file('video');
            $videioName = "library_video" . time() . '.' . $videio->getClientOriginalExtension();
            $videio->move(public_path('uploade'), $videioName);
            $data['video'] = $videioName;

        }

        Setting::create($data);

        return redirect()->back()->with('success', 'Video uploaded!');
    }

    public function libraryManagmentLandingPage(){
        $happy_customers = Feedback::withoutGlobalScopes()->leftJoin('libraries', 'feedback.library_id', '=', 'libraries.id')->leftJoin('branches', 'libraries.id', '=', 'branches.library_id')->leftJoin('cities', 'cities.id', 'branches.city_id')->where('feedback.rating', '>', 4)->select('libraries.library_owner', 'libraries.library_name', 'libraries.created_at', 'feedback.*', 'cities.city_name')->get();
        $subscriptions = Subscription::with('permissions')->get();
        $premiumSub = Subscription::orderBy('id', 'DESC')->first();
        return view('site.library-managment-portal',compact('premiumSub','subscriptions','happy_customers'));
    }

    public function leadstore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'library_name' => 'required|string|max:255',
            'contact_number' => 'required|string|max:15',
            'email' => 'required|email|max:255',
            'terms' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        unset($data['terms']);
        DB::table('lp_lead')->insert($data);
         \Log::info('landingPageSuccessMail');
        $this->landingPageSuccessMail($data);
       
        return response()->json([
            'status' => 'success',
            'message' => 'Inquiry submitted successfully!'
        ]);
    }

     public function landingPageSuccessMail($data){
          Mail::send('email.lending-page-response-mail', $data, function($message) use ($data) {
            $message->to($data['email'], $data['library_name'])->subject('Welcome to Libraro – Thank You for Connecting With Us');
        });
    }
}
