<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin > App Management > Festivals (table india_festivals).
 * The library dashboard and both apps show "Wish you happy <festival>" on the festival_date
 * (they read this table directly), so a date here goes live on that day with no other change.
 * festival_id has no AUTO_INCREMENT in the existing table, so new ids are MAX + 1 inside a lock.
 */
class FestivalController extends Controller
{
    public function index(Request $request)
    {
        $years = DB::table('india_festivals')->whereNotNull('festival_date')
            ->selectRaw('DISTINCT YEAR(festival_date) AS y')->orderBy('y')->pluck('y')->map(fn ($y) => (int) $y);
        $thisYear = (int) now()->year;
        $year = (int) $request->query('year', $years->contains($thisYear) ? $thisYear : ($years->last() ?? $thisYear));

        $festivals = DB::table('india_festivals')->whereYear('festival_date', $year)
            ->orderBy('festival_date')->orderBy('festival_name')->get();
        $dupDates = $festivals->groupBy('festival_date')->filter(fn ($g) => $g->count() > 1)->keys()->all();

        $today = DB::table('india_festivals')->whereDate('festival_date', now()->toDateString())->orderBy('festival_id')->first();
        $next = DB::table('india_festivals')->whereDate('festival_date', '>', now()->toDateString())->orderBy('festival_date')->first();
        $countsByYear = DB::table('india_festivals')->whereNotNull('festival_date')
            ->selectRaw('YEAR(festival_date) AS y, COUNT(*) AS n')->groupBy('y')->pluck('n', 'y');

        return view('administrator.app.festivals', compact('years', 'year', 'thisYear', 'festivals', 'dupDates', 'today', 'next', 'countsByYear'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $id = (int) DB::table('india_festivals')->lockForUpdate()->max('festival_id') + 1;
            DB::table('india_festivals')->insert(['festival_id' => $id] + $data);
        });

        return redirect()->route('admin.app.festivals', ['year' => Carbon::parse($data['festival_date'])->year])->with('success', 'Festival added.');
    }

    public function update(Request $request, int $id)
    {
        abort_unless(DB::table('india_festivals')->where('festival_id', $id)->exists(), 404);
        $data = $this->validated($request, $id);
        DB::table('india_festivals')->where('festival_id', $id)->update($data);

        return redirect()->route('admin.app.festivals', ['year' => Carbon::parse($data['festival_date'])->year])->with('success', 'Festival updated.');
    }

    public function destroy(int $id)
    {
        $row = DB::table('india_festivals')->where('festival_id', $id)->first();
        abort_unless($row, 404);
        DB::table('india_festivals')->where('festival_id', $id)->delete();

        return redirect()->route('admin.app.festivals', ['year' => $row->festival_date ? Carbon::parse($row->festival_date)->year : null])->with('success', 'Festival deleted.');
    }

    /** copy one year's list to the next year, same day and month; festivals already in that year are skipped */
    public function copyYear(Request $request)
    {
        $data = $request->validate(['from_year' => ['required', 'integer', 'min:2000', 'max:2100']]);
        $from = (int) $data['from_year'];
        $to = $from + 1;

        $source = DB::table('india_festivals')->whereYear('festival_date', $from)->orderBy('festival_date')->get();
        if ($source->isEmpty()) {
            return back()->with('error', "There are no festivals in {$from} to copy.");
        }

        $added = 0;
        $skipped = 0;
        DB::transaction(function () use ($source, $to, &$added, &$skipped) {
            $existing = DB::table('india_festivals')->whereYear('festival_date', $to)->pluck('festival_name')
                ->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
            $id = (int) DB::table('india_festivals')->lockForUpdate()->max('festival_id');
            foreach ($source as $f) {
                if (in_array(mb_strtolower(trim((string) $f->festival_name)), $existing, true)) {
                    $skipped++;
                    continue;
                }
                $d = Carbon::parse($f->festival_date);
                $day = min($d->day, Carbon::create($to, $d->month, 1)->daysInMonth); // 29 Feb -> 28 Feb
                DB::table('india_festivals')->insert([
                    'festival_id' => ++$id,
                    'festival_name' => $f->festival_name,
                    'festival_date' => Carbon::create($to, $d->month, $day)->toDateString(),
                    'description' => $f->description,
                ]);
                $added++;
            }
        });

        $msg = "{$added} " . str('festival')->plural($added) . " copied to {$to}" . ($skipped ? ", {$skipped} already there" : '') . '. Festivals whose date changes every year (Holi, Diwali, Eid…) still need their new date.';

        return redirect()->route('admin.app.festivals', ['year' => $to])->with($added ? 'success' : 'warning', $msg);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['festival_name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('festival_name')))]);
        $data = $request->validate([
            'festival_name' => ['required', 'string', 'max:100'],
            'festival_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'festival_name.required' => 'Enter the festival name.',
            'festival_date.required' => 'Choose the date.',
        ]);

        $date = Carbon::parse($data['festival_date'])->toDateString();
        $dup = DB::table('india_festivals')->whereRaw('LOWER(festival_name) = ?', [mb_strtolower($data['festival_name'])])
            ->whereYear('festival_date', Carbon::parse($date)->year)
            ->when($ignoreId, fn ($q) => $q->where('festival_id', '!=', $ignoreId))->exists();
        if ($dup) {
            throw \Illuminate\Validation\ValidationException::withMessages(['festival_name' => 'This festival is already in ' . Carbon::parse($date)->year . '.']);
        }

        return ['festival_name' => $data['festival_name'], 'festival_date' => $date, 'description' => $data['description'] ?? null];
    }
}
