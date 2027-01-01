<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin > Masters > How to use (table `how-to-use`).
 * The library panel guide, the library app and Limo AI read this table directly, so a saved
 * topic is live at once. Steps are plain text, one step per line.
 * Note: the update column is really spelled `upated_at` in the existing table.
 */
class HelpTopicController extends Controller
{
    private const TABLE = 'how-to-use';

    /** category value stored in the table => label shown to the admin */
    public const CATEGORIES = [
        'start' => 'Getting started',
        'booking' => 'Seat booking',
        'learner' => 'Learners',
        'payments' => 'Payments',
        'attendance' => 'Attendance',
        'messages' => 'Messages',
        'masters' => 'Library masters',
        'reports' => 'Reports',
        'online' => 'Online booking',
        'learners_app' => 'Learner app',
        'limo' => 'Limo AI',
        'account' => 'Account',
    ];

    public function index()
    {
        $topics = DB::table(self::TABLE)->orderBy('sort_order')->orderBy('id')->get();
        $categories = self::CATEGORIES;
        // a category that is in the table but not in the list above still gets a readable label
        foreach ($topics->pluck('category')->filter()->unique() as $c) {
            $categories[$c] ??= ucfirst(str_replace('_', ' ', $c));
        }

        return view('administrator.masters.how-to-use', compact('topics', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::table(self::TABLE)->insert($data + [
            'sort_order' => $this->nextOrder($data['category']),
            'created_at' => now(),
            'upated_at' => now(),
        ]);

        return redirect()->route('admin.masters.howto')->with('success', 'Help topic added.');
    }

    public function update(Request $request, int $id)
    {
        $row = DB::table(self::TABLE)->where('id', $id)->first();
        abort_unless($row, 404);
        $data = $this->validated($request, $id);
        if ($data['category'] !== $row->category) {
            $data['sort_order'] = $this->nextOrder($data['category']);
        }
        DB::table(self::TABLE)->where('id', $id)->update($data + ['upated_at' => now()]);

        return redirect()->route('admin.masters.howto')->with('success', 'Help topic updated.');
    }

    public function destroy(int $id)
    {
        abort_unless(DB::table(self::TABLE)->where('id', $id)->delete(), 404);

        return redirect()->route('admin.masters.howto')->with('success', 'Help topic deleted.');
    }

    /** new topics go to the end of their category */
    private function nextOrder(string $category): int
    {
        $max = DB::table(self::TABLE)->where('category', $category)->max('sort_order');

        return (int) ($max ?? DB::table(self::TABLE)->max('sort_order')) + 1;
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $known = DB::table(self::TABLE)->whereNotNull('category')->distinct()->pluck('category')->all();

        return $request->validate([
            'category' => ['required', Rule::in(array_unique(array_merge(array_keys(self::CATEGORIES), $known)))],
            'operation_name' => ['required', 'string', 'max:255', Rule::unique(self::TABLE, 'operation_name')->ignore($ignoreId)],
            'hindi_question' => ['nullable', 'string', 'max:500'],
            'usage_english' => ['required', 'string', 'max:10000'],
            'usage_hindi' => ['required', 'string', 'max:15000'],
        ], [
            'category.required' => 'Choose a category.',
            'operation_name.required' => 'Enter the topic name.',
            'operation_name.unique' => 'A topic with this name already exists.',
            'usage_english.required' => 'Write the steps in English.',
            'usage_hindi.required' => 'Write the steps in Hindi (the app shows both languages).',
        ]);
    }
}
