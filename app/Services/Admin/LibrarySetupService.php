<?php

namespace App\Services\Admin;

use App\Models\Library;
use App\Models\LibraryTransaction;
use App\Models\PlanPrice;
use App\Models\PlanType;
use App\Services\LibraryConfigurationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Lets the admin panel set up a library with the owner's own code, so both sides always follow
 * the same rules (LibraryConfigurationService, BranchController@branchConfigure).
 */
class LibrarySetupService
{
    public function __construct(private LibraryConfigurationService $configuration)
    {
    }

    /**
     * Run $callback as if the library's owner were logged in, for this call only: the helpers and
     * global scopes (getLibraryId(), LibraryScope, HasBranch...) then see this library.
     * Nothing is written to the session, and the admin stays logged in.
     */
    public function asOwner(Library $library, callable $callback)
    {
        $owner = Library::withTrashed()->findOrFail($library->id);
        $owner->setAttribute('current_branch', null); // all branches of the library
        $owner->syncOriginalAttribute('current_branch');

        $guard = Auth::guard('library');
        $guard->setUser($owner);

        try {
            return $callback($owner);
        } finally {
            $guard->forgetUser();
        }
    }

    /** A paid plan is running today (extend days included), as in LibraryService::processSingleLibrary(). */
    public function hasRunningPlan(Library $library): bool
    {
        $today = Carbon::today('Asia/Kolkata')->toDateString();

        return LibraryTransaction::withoutGlobalScopes()
            ->where('library_id', $library->id)
            ->where('is_paid', 1)
            ->whereDate('start_date', '<=', $today)
            ->get(['end_date'])
            ->contains(fn ($t) => $t->end_date
                && Carbon::parse($t->end_date)->addDays((int) $library->extend_days)->toDateString() >= $today);
    }

    /** Why branches / first shifts cannot be set up yet (the owner's order: OTP, payment, branch), or null. */
    public function blockedReason(Library $library): ?string
    {
        return match (true) {
            $library->deleted_at !== null => 'This library is deleted. Restore it first.',
            $library->email_verified_at === null => 'Verify the library\'s e-mail (OTP) first.',
            ! $this->hasRunningPlan($library) => 'Record the plan payment first. Branches and shifts are set up after that.',
            default => null,
        };
    }

    /**
     * Enough for the library to go live, as in the owner's flow (LibraryController@configrationStore): an active
     * branch, a plan, a shift and its price. Floors are optional there, unlike in Library::isSetupComplete().
     */
    public function isReady(Library $library): bool
    {
        $has = fn (string $table) => DB::table($table)->where('library_id', $library->id)->whereNull('deleted_at');

        return $has('branches')->where('status', 1)->exists()
            && $has('plans')->exists()
            && $has('plan_types')->exists()
            && $has('plan_prices')->exists();
    }

    /** Set-up steps in the owner's order, for the library page. */
    public function steps(Library $library): array
    {
        $branchIds = DB::table('branches')->where('library_id', $library->id)->where('status', 1)->whereNull('deleted_at')->orderBy('id')->pluck('id');
        $shifts = DB::table('plan_types')->where('library_id', $library->id)->whereNull('deleted_at')->exists()
            && DB::table('plan_prices')->where('library_id', $library->id)->whereNull('deleted_at')->exists();

        return [
            'verified' => $library->email_verified_at !== null,
            'paid' => $this->hasRunningPlan($library),
            'branch' => $branchIds->isNotEmpty(),
            'floor' => DB::table('floors')->whereIn('branch_id', $branchIds)->whereNull('deleted_at')->exists(),
            'shifts' => $shifts,
            'active' => (int) $library->status === 1,
            'branch_id' => $branchIds->first(),
        ];
    }

    /**
     * After a save: when it completed the set-up, do what the owner's last step does
     * (LibraryController@configrationStore): library number, active status, success mail.
     * $wasComplete: a library that was already complete but inactive was switched off on purpose.
     */
    public function finishIfReady(int $libraryId, bool $wasComplete): bool
    {
        $library = Library::find($libraryId);
        if (! $library || $wasComplete || (int) $library->status === 1
            || ! $this->isReady($library) || ! $this->hasRunningPlan($library)) {
            return false;
        }

        if (empty($library->library_no)) {
            $library->library_no = generateLibraryCode();
        }
        $library->status = 1;
        $library->save();

        $data = ['name' => $library->library_name, 'email' => $library->email, 'library_no' => $library->library_no];
        try {
            Mail::send('email.successful-lib-regi', $data, function ($m) use ($data) {
                $m->to($data['email'], $data['name'])->subject('Library Registration Successful');
            });
        } catch (\Throwable $e) {
            Log::error('Admin: set-up success mail failed', ['library_id' => $library->id, 'message' => $e->getMessage()]);
        }

        return true;
    }

    /**
     * Save a branch's shifts through the owner's LibraryConfigurationService::shiftConfigure().
     * $rows: plan_type_id, day_type_id, custom_plan_type, start_time, end_time (H:i), price.
     * $advancedIds: shifts of the advanced-shift feature; that service would delete them, so they are kept out of it.
     *
     * @return array{status: bool, message: string, activated?: bool}
     */
    public function saveShifts(Library $library, int $branchId, array $rows, array $advancedIds): array
    {
        $wasComplete = $this->isReady($library);

        DB::beginTransaction();
        try {
            DB::table('plan_types')->whereIn('id', $advancedIds)->update(['branch_id' => null]);

            $rows = $this->reviveDeletedShifts($branchId, $rows);
            [$rows, $keep] = $this->exactHours($branchId, $rows);
            [$rows, $twins] = $this->splitOldTwins($rows, $keep);
            $twinIds = array_column($twins, 'plan_type_id');
            DB::table('plan_types')->whereIn('id', $twinIds)->update(['branch_id' => null]);

            $result = $this->asOwner($library, fn () => $this->configuration->shiftConfigure(['plan_types' => $rows], $branchId, false));
            if (! $result['status']) {
                DB::rollBack();

                return ['status' => false, 'message' => $result['message']];
            }

            DB::table('plan_types')->whereIn('id', array_merge($advancedIds, $twinIds))->update(['branch_id' => $branchId]);
            foreach ($keep as $id => $stored) {
                DB::table('plan_types')->where('id', $id)->update($stored);
            }
            foreach ($twins as $row) {
                $this->saveNameAndPrice($library->id, $branchId, $row);
            }

            // shiftConfigure() switches the library on whatever its plan is (an owner only gets there after
            // paying). Here the library may be expired or switched off, so finishIfReady() decides instead.
            DB::table('libraries')->where('id', $library->id)->update(['status' => (int) $library->status]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return ['status' => true, 'message' => 'Shifts saved successfully.', 'activated' => $this->finishIfReady($library->id, $wasComplete)];
    }

    /**
     * shiftConfigure() also counts deleted shifts as duplicates. A new row that matches a deleted shift
     * brings that one back (its learner history stays linked); the other deleted ones are removed,
     * which shiftConfigure() does as well at its end.
     */
    private function reviveDeletedShifts(int $branchId, array $rows): array
    {
        $deleted = PlanType::withoutGlobalScopes()->where('branch_id', $branchId)->whereNotNull('deleted_at')->orderByDesc('id')->get();
        if ($deleted->isEmpty()) {
            return $rows;
        }

        $time = fn ($t) => $t ? Carbon::parse($t)->format('H:i') : null;
        foreach ($rows as &$row) {
            if (! empty($row['plan_type_id'])) {
                continue;
            }
            $match = $deleted->search(fn ($s) => (int) $s->day_type_id === (int) $row['day_type_id']
                && ((int) $row['day_type_id'] !== 0
                    || ($time($s->start_time) === $row['start_time'] && $time($s->end_time) === $row['end_time'])));
            if ($match !== false) {
                DB::table('plan_types')->where('id', $deleted[$match]->id)->update(['deleted_at' => null]);
                $row['plan_type_id'] = $deleted[$match]->id;
                $deleted->forget($match);
            }
        }
        unset($row);

        $inUse = DB::table('learner_detail')->where('branch_id', $branchId)->where('status', 1)->pluck('plan_type_id')->all();
        $ids = $deleted->pluck('id')->diff($inUse)->values();
        PlanPrice::withoutGlobalScopes()->whereIn('plan_type_id', $ids)->forceDelete();
        PlanType::withoutGlobalScopes()->whereIn('id', $ids)->forceDelete();

        return $rows;
    }

    /**
     * slot_hours = end - start to the minute, as the owner's code demands. A shift whose times are unchanged keeps
     * its stored times and hours ("24:00", "any 4 hours of the day"...): they are put back after the save.
     *
     * @return array{0: array, 1: array<int, array>}
     */
    private function exactHours(int $branchId, array $rows): array
    {
        $shifts = PlanType::withoutGlobalScopes()->where('branch_id', $branchId)->get()->keyBy('id');
        $active = DB::table('learner_detail')->where('branch_id', $branchId)->where('status', 1)->pluck('plan_type_id')->flip();
        $keep = [];

        foreach ($rows as &$row) {
            $minutes = Carbon::parse($row['start_time'])->diffInMinutes(Carbon::parse($row['end_time']), false);
            $minutes = $minutes <= 0 ? $minutes + 1440 : $minutes;
            $row['slot_hours'] = $minutes % 60 === 0 ? intdiv($minutes, 60) : round($minutes / 60, 4);

            $shift = $shifts->get((int) ($row['plan_type_id'] ?? 0));
            if (! $shift || ! $shift->start_time || ! $shift->end_time || (int) $shift->day_type_id !== (int) $row['day_type_id']
                || Carbon::parse($shift->start_time)->format('H:i') !== $row['start_time']
                || Carbon::parse($shift->end_time)->format('H:i') !== $row['end_time']) {
                continue;
            }

            $keep[$shift->id] = ['start_time' => $shift->start_time, 'end_time' => $shift->end_time, 'slot_hours' => $shift->slot_hours];
            if ((int) round((float) $shift->slot_hours * 60) === $minutes) {
                $row['slot_hours'] = $shift->slot_hours;
                continue;
            }
            // the old admin form cut part-hours (4.5 saved as 4) and the owner could not save such a shift: corrected
            if ((float) $shift->slot_hours === (float) intdiv($minutes, 60) && ! isset($active[$shift->id])) {
                unset($keep[$shift->id]);
            }
            DB::table('plan_types')->where('id', $shift->id)->update(['slot_hours' => $row['slot_hours']]);
        }
        unset($row);

        return [$rows, $keep];
    }

    /**
     * The owner's single-shift form allows several custom shifts at the same time, shiftConfigure() does not.
     * Those that exist already and keep their time are saved apart (name and price); new ones are still refused.
     *
     * @return array{0: array, 1: array}
     */
    private function splitOldTwins(array $rows, array $keep): array
    {
        $seen = $twins = [];
        foreach ($rows as $i => $row) {
            if ((int) $row['day_type_id'] !== 0 || ! isset($keep[(int) ($row['plan_type_id'] ?? 0)])) {
                continue;
            }
            $key = $row['start_time'] . '-' . $row['end_time'];
            if (isset($seen[$key])) {
                $twins[] = $row;
                unset($rows[$i]);
            }
            $seen[$key] = true;
        }

        return [$rows, $twins];
    }

    private function saveNameAndPrice(int $libraryId, int $branchId, array $row): void
    {
        DB::table('plan_types')->where('id', $row['plan_type_id'])->update(['name' => $row['custom_plan_type'], 'updated_at' => now()]);

        $planId = DB::table('plans')->where('library_id', $libraryId)->where('plan_id', 1)->where('type', 'MONTH')->whereNull('deleted_at')->value('id');
        $keys = ['library_id' => $libraryId, 'branch_id' => $branchId, 'plan_id' => $planId, 'plan_type_id' => $row['plan_type_id']];
        $price = PlanPrice::withoutGlobalScopes()->where($keys)->orderByRaw('deleted_at IS NOT NULL')->orderBy('id')->first();
        $price ? $price->forceFill(['price' => $row['price'], 'deleted_at' => null])->save() : PlanPrice::create($keys + ['price' => $row['price']]);
    }
}
