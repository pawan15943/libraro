<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin > App Management > Banners (library app + learner app sliders), stored in app_banners.
 * The apps' API reads them through App\Support\AppBanners, so changes show in the apps at once.
 * Images are saved under public/upload/app_banners; the seeded rows point at the existing public/img/slider files,
 * which are never deleted from here.
 */
class AppBannerController extends Controller
{
    public const SLOTS = [
        'library' => ['dashboard_slider' => 'Dashboard slider', 'profile_slider' => 'Top banners'],
        'learner' => ['home_slider' => 'Home slider', 'profile_slider' => 'Profile banners'],
    ];

    private const UPLOAD_DIR = 'upload/app_banners'; // public/upload is the app's writable upload folder (see upload_url())

    public function index(Request $request)
    {
        $app = array_key_exists($request->query('app'), self::SLOTS) ? $request->query('app') : 'library';
        $banners = DB::table('app_banners')->where('app', $app)
            ->orderByRaw("FIELD(slot, '" . implode("','", array_keys(self::SLOTS[$app])) . "')")
            ->orderBy('sort_order')->orderBy('id')->get();
        $counts = DB::table('app_banners')->select('app', DB::raw('COUNT(*) AS n'))->groupBy('app')->pluck('n', 'app');
        $slots = self::SLOTS[$app];

        return view('administrator.app.banners', compact('app', 'banners', 'counts', 'slots'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['image'] = $this->saveImage($request);
        if (! $data['image']) {
            return back()->withInput()->with('error', 'The image could not be saved on the server (upload folder not writable). Nothing was added.');
        }
        $data['created_by'] = Auth::guard('web')->id();
        $data['created_at'] = $data['updated_at'] = now();
        DB::table('app_banners')->insert($data);

        return redirect()->route('admin.app.banners', ['app' => $data['app']])->with('success', 'Banner added.');
    }

    public function update(Request $request, int $id)
    {
        $banner = DB::table('app_banners')->where('id', $id)->first();
        abort_unless($banner, 404);

        $data = $this->validated($request, false);
        if ($request->hasFile('image')) {
            $data['image'] = $this->saveImage($request);
            if (! $data['image']) {
                return back()->withInput()->with('error', 'The new image could not be saved on the server (upload folder not writable). Nothing was changed.');
            }
        }
        $data['updated_at'] = now();
        DB::table('app_banners')->where('id', $id)->update($data);
        if (isset($data['image']) && $data['image'] !== $banner->image) {
            $this->deleteImage($banner->image); // after the row points at the new file
        }

        return redirect()->route('admin.app.banners', ['app' => $data['app']])->with('success', 'Banner updated.');
    }

    public function toggle(int $id)
    {
        $banner = DB::table('app_banners')->where('id', $id)->first();
        abort_unless($banner, 404);
        DB::table('app_banners')->where('id', $id)->update(['is_active' => $banner->is_active ? 0 : 1, 'updated_at' => now()]);

        return redirect()->route('admin.app.banners', ['app' => $banner->app])
            ->with('success', $banner->is_active ? 'Banner hidden.' : 'Banner is active again.');
    }

    public function destroy(int $id)
    {
        $banner = DB::table('app_banners')->where('id', $id)->first();
        abort_unless($banner, 404);
        DB::table('app_banners')->where('id', $id)->delete();
        $this->deleteImage($banner->image);

        return redirect()->route('admin.app.banners', ['app' => $banner->app])->with('success', 'Banner deleted.');
    }

    private function validated(Request $request, bool $creating): array
    {
        $app = (string) $request->input('app');
        $data = $request->validate([
            'app' => ['required', Rule::in(array_keys(self::SLOTS))],
            'slot' => ['required', Rule::in(array_keys(self::SLOTS[$app] ?? []))],
            'title' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'in:0,1'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'slot.required' => 'Choose where the banner shows.',
            'slot.in' => 'Choose where the banner shows.',
            'image.required' => 'Choose a banner image.',
            'image.max' => 'The image must be 2 MB or smaller.',
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
        ]);

        return [
            'app' => $data['app'],
            'slot' => $data['slot'],
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'link' => $data['link'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'is_active' => (int) ($data['is_active'] ?? 0),
        ];
    }

    /** @return string|null path under public/, or null when the server cannot write the file */
    private function saveImage(Request $request): ?string
    {
        $file = $request->file('image');
        $name = now()->format('YmdHis') . '-' . Str::lower(Str::random(8)) . '.' . strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        try {
            File::ensureDirectoryExists(public_path(self::UPLOAD_DIR));
            $file->move(public_path(self::UPLOAD_DIR), $name);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        return self::UPLOAD_DIR . '/' . $name;
    }

    /** only files this page uploaded are removed; img/slider originals stay */
    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, self::UPLOAD_DIR . '/')
            && ! DB::table('app_banners')->where('image', $path)->exists()) {
            File::delete(public_path($path));
        }
    }
}
