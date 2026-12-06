<?php

namespace App\Http\Controllers;

use App\Models\LibraryAchiever;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Settings → Student selections: the library's selected students / toppers (photo, name, exam, rank or status,
 * year). One list per library, shown on the public page of every branch (site/library-details).
 */
class AchieverController extends Controller
{
    private const DIR = 'upload/achievers';

    public function index()
    {
        $items = LibraryAchiever::where('library_id', getLibraryId())
            ->orderByDesc('year')->orderBy('sort_order')->orderByDesc('id')->get();
        $branches = \App\Models\Branch::withoutGlobalScopes()->where('library_id', getLibraryId())
            ->whereNull('deleted_at')->whereNotNull('slug')->get(['id', 'name', 'display_name', 'slug']);

        return view('library.achievers', compact('items', 'branches'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['library_id'] = getLibraryId();
        $data['photo'] = $this->savePhoto($request);
        LibraryAchiever::create($data);

        return redirect()->route('achievers.index')->with('success', __('Selection added. It now shows on all your branch pages.'));
    }

    public function update(Request $request, $id)
    {
        $item = LibraryAchiever::where('library_id', getLibraryId())->findOrFail($id);
        $data = $this->validated($request, false);
        if ($request->hasFile('photo')) {
            $this->deletePhoto($item->photo);
            $data['photo'] = $this->savePhoto($request);
        } elseif ($request->boolean('remove_photo')) {
            $this->deletePhoto($item->photo);
            $data['photo'] = null;
        }
        $item->update($data);

        return redirect()->route('achievers.index')->with('success', __('Selection updated.'));
    }

    public function destroy($id)
    {
        $item = LibraryAchiever::where('library_id', getLibraryId())->findOrFail($id);
        $this->deletePhoto($item->photo);
        $item->update(['photo' => null]);
        $item->delete();

        return redirect()->route('achievers.index')->with('success', __('Selection removed.'));
    }

    private function validated(Request $request, bool $isNew): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'exam' => 'required|string|max:120',
            'result' => 'required|string|max:120',
            'year' => 'nullable|integer|min:1990|max:' . (now()->year + 1),
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ], [
            'name.required' => __('Enter the student\'s name.'),
            'exam.required' => __('Enter the exam, e.g. UPSC CSE or SSC CGL.'),
            'result.required' => __('Enter the rank or status, e.g. AIR 45 or Selected.'),
            'photo.image' => __('Choose a JPG, PNG or WebP photo.'),
            'photo.max' => __('The photo must be 2 MB or smaller.'),
        ]);
        unset($data['photo']);
        $data['status'] = $request->boolean('status', true);

        return $data;
    }

    private function savePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }
        $file = $request->file('photo');
        $dir = public_path(self::DIR);
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0775, true);
        }
        $name = 'ach_' . getLibraryId() . '_' . Str::random(12) . '.' . strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $file->move($dir, $name);

        return self::DIR . '/' . $name;
    }

    private function deletePhoto(?string $path): void
    {
        if ($path && str_starts_with($path, self::DIR . '/')) {
            File::delete(public_path($path));
        }
    }
}
