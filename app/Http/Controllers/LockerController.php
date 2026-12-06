<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\LockerService;
use Illuminate\Http\Request;

/**
 * Lockers of a branch (docs/LOCKERS.md): the locker map (every locker with its booking and bill) and
 * saving the locker series from Branches → "Lockers".
 */
class LockerController extends Controller
{
    /** Locker map of the current branch, like the seat map. */
    public function index()
    {
        $branchId = getCurrentBranch();
        $map = LockerService::map($branchId);
        $branch = Branch::where('library_id', getLibraryId())->find($branchId);

        return view('locker.map', [
            'map' => $map,
            'branch' => $branch,
            'range' => LockerService::rangeLabel($branchId),
            'lockerFee' => (float) ($branch->locker_amount ?? 0),
        ]);
    }

    /**
     * Saves the Lockers page of a branch of the signed-in library: on / off, the monthly fee and the series.
     * Off keeps the fee and the series as they are (they come back when lockers are turned on again).
     */
    public function updateSeries(Request $request, $id)
    {
        $branch = Branch::where('library_id', getLibraryId())->find($id);
        if (! $branch) {
            return response()->json(['success' => false, 'message' => __('Branch not found.')], 404);
        }

        // old clients post only the series: they mean "on"
        $on = ! $request->has('locker_enabled') || $request->boolean('locker_enabled');

        if ($on) {
            $columns = [];
            if ($request->has('locker_amount')) {
                $amount = trim((string) $request->input('locker_amount'));
                if ($amount !== '' && (! ctype_digit($amount) || (int) $amount > 99999)) {
                    $error = __('Enter the locker fee in rupees, 0 to 99,999.');

                    return response()->json(['success' => false, 'message' => $error, 'errors' => ['locker_series' => [$error]]], 422);
                }
                $columns['locker_amount'] = (int) ($amount === '' ? 0 : $amount);
            }

            [$series, $error] = LockerService::seriesFromInput(
                $request->input('locker_prefix'), $request->input('locker_from'), $request->input('locker_to'), $branch->id
            );
            if ($error) {
                return response()->json(['success' => false, 'message' => $error, 'errors' => ['locker_series' => [$error]]], 422);
            }

            $branch->update($columns + $series);
        }

        LockerService::setEnabled($branch->id, $on);
        LockerService::forget($branch->id);

        return response()->json(['success' => true, 'message' => __('Lockers saved.'), 'redirect' => route('branch.list')]);
    }
}
