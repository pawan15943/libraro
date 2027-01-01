<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\LibraryManageController;
use App\Models\Branch;
use App\Models\City;
use App\Models\Floor;
use App\Models\Hour;
use App\Models\LearnerDetail;
use App\Models\Library;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\PlanType;
use App\Models\State;
use App\Services\Admin\LibrarySetupService;
use App\Services\LibraryConfigurationService;
use App\Support\LibraryContact;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

// Superadmin-side management of a library's branches (and their Plans, Plan Types,
// Plan Prices, Seats/Hours, and profile edit) - reached from the Library List's
// "Branches" action. Split out of LibraryController to keep this self-contained
// feature separate from that controller's tenant-facing library CRUD.
class LibraryAdminController extends Controller
{
    public function __construct(private LibrarySetupService $setup)
    {
    }

    public function branches($id)
    {
        $library = Library::findOrFail($id);

        $branches = Branch::withoutGlobalScopes()
            ->where('library_id', $id)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();
        $blocked = $this->setup->blockedReason($library) ?? $this->branchLimit($library);

        return view('administrator.library-branches', compact('library', 'branches', 'blocked'));
    }

    /* ---- add / switch / delete a branch: same rules as the owner's panel and app ---- */

    public function createBranch($id)
    {
        $library = Library::findOrFail($id);
        if ($reason = $this->setup->blockedReason($library) ?? $this->branchLimit($library)) {
            return redirect()->route('library.show', $library->id)->with('error', $reason);
        }

        $isFirst = ! DB::table('branches')->where('library_id', $library->id)->whereNull('deleted_at')->exists();
        $needsPlans = ! DB::table('plans')->where('library_id', $library->id)->whereNull('deleted_at')->exists();
        $allow24 = $this->allows24Hours($library);

        return view('administrator.branch-create', compact('library', 'isFirst', 'needsPlans', 'allow24'));
    }

    /** Runs the owner's own BranchController@branchConfigure for this library. */
    public function storeBranch(Request $request, $id)
    {
        $library = Library::findOrFail($id);
        if ($reason = $this->setup->blockedReason($library)) {
            return response()->json(['status' => false, 'message' => $reason], 400);
        }

        LibraryContact::keepSaved($request, ['email' => $library->email, 'mobile' => $library->library_mobile]);
        // the owner's form limits these in the browser only; here they are checked before its code runs
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'seats' => 'required|integer|min:1|max:5000',
            'hour' => 'required|integer|min:1|max:' . ($this->allows24Hours($library) ? 24 : 23),
            'locker_amount' => 'required|integer|min:0|max:9999999',
            'token_money' => 'nullable|integer|min:0|max:9999999',
            'extend_days' => 'required|integer|min:0|max:30',
            'founder_day' => 'required|date',
            'upi_id' => 'nullable|string|max:250',
            'plans' => 'nullable|array',
            'plans.*' => ['string', 'regex:/^[1-9]\d{0,2} (DAY|WEEK|MONTH|YEAR)$/'],
            'floors' => 'nullable|array|max:50',
            'floors.*.from' => 'nullable|integer|min:1|max:99999',
            'floors.*.to' => 'nullable|integer|min:1|max:99999',
        ], ['hour.max' => '24 hours is not part of this library\'s plan.']);

        $wasComplete = $this->setup->isReady($library);
        $response = $this->setup->asOwner($library, fn () => app(BranchController::class)
            ->branchConfigure($request, app(LibraryConfigurationService::class)));
        $data = $response instanceof JsonResponse ? $response->getData(true) : [];
        if (($data['status'] ?? false) !== true) {
            return $response;
        }

        $branch = DB::table('branches')->where('library_id', $library->id)->whereNull('deleted_at')->orderByDesc('id')->first();
        // the owner keeps the branch they are working in; only a first branch becomes the current one
        if ($library->current_branch) {
            DB::table('libraries')->where('id', $library->id)->update(['current_branch' => $library->current_branch]);
        }
        $this->setup->finishIfReady($library->id, $wasComplete);
        session()->flash('success', 'Branch added. Now add its shifts and their 1-month prices.');

        return response()->json(['status' => true, 'message' => $data['message'], 'redirect' => \Illuminate\Support\Facades\Gate::allows('has-permission', ['manage-branch-plans'])
            ? route('library.branch.plantypes', $branch->id) : route('library.branches', $branch->library_id)]);
    }

    /** branches.status on / off. */
    public function toggleBranch($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::findOrFail($branch->library_id);

        // without an active branch the owner is sent back to the branch set-up page
        if ($branch->status && ! $this->otherBranches($branch)->where('status', 1)->exists()) {
            return back()->with('error', 'This is the library\'s only active branch, so it cannot be switched off.');
        }

        $wasComplete = $this->setup->isReady($library);
        DB::table('branches')->where('id', $branch->id)->update(['status' => $branch->status ? 0 : 1, 'updated_at' => now()]);
        $this->setup->finishIfReady($library->id, $wasComplete);

        return back()->with('success', $branch->status ? 'Branch switched off.' : 'Branch is active again.');
    }

    /** Soft delete. Not the only branch, not the owner's current one (web panel), not one with learners (app). */
    public function deleteBranch($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::findOrFail($branch->library_id);

        $error = match (true) {
            ! $this->otherBranches($branch)->exists() => 'This is the library\'s only branch, so it cannot be deleted.',
            (int) $library->current_branch === (int) $branch->id => 'The owner is working in this branch right now. They must switch to another branch first.',
            LearnerDetail::withoutGlobalScopes()->where('branch_id', $branch->id)->exists() => 'Cannot delete this branch. Learners are assigned to it.',
            $branch->status && ! $this->otherBranches($branch)->where('status', 1)->exists() => 'This is the library\'s only active branch, so it cannot be deleted.',
            default => null,
        };
        if ($error) {
            return back()->with('error', $error);
        }

        $branch->delete();

        return redirect()->route('library.branches', $library->id)->with('success', 'Branch deleted.');
    }

    private function otherBranches(Branch $branch)
    {
        return DB::table('branches')->where('library_id', $branch->library_id)->where('id', '!=', $branch->id)->whereNull('deleted_at');
    }

    /** branchCountValidation() message when the plan allows no more branches, else null. */
    private function branchLimit(Library $library): ?string
    {
        $check = $this->setup->asOwner($library, fn () => branchCountValidation());

        return $check['success'] ? $check['message'] : null;
    }

    /** 24-hour opening needs the "All Day" permission of the library's plan (same check as the owner's form). */
    private function allows24Hours(Library $library): bool
    {
        return (bool) ($library->subscription && $library->subscription->permissions()->where('name', 'All Day')->exists());
    }

    private function resolveBranchForAdmin($branchId)
    {
        return Branch::withoutGlobalScopes()->whereNull('deleted_at')->findOrFail($branchId);
    }

    private function branchHasActiveLearnersForPlanType($branchId, $planTypeId): bool
    {
        return LearnerDetail::withoutGlobalScopes()
            ->where('status', 1)
            ->where('branch_id', $branchId)
            ->where('plan_type_id', $planTypeId)
            ->exists();
    }

    private function planHasActiveLearners($libraryId, $planId): bool
    {
        return LearnerDetail::withoutGlobalScopes()
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->where('library_id', $libraryId)
            ->where('plan_id', $planId)
            ->exists();
    }

    /** The library's live "1 Month" plan (shift prices are set on it). */
    private function monthlyPlan($libraryId): ?Plan
    {
        return Plan::withoutGlobalScopes()
            ->where('library_id', $libraryId)
            ->where('plan_id', 1)
            ->where('type', 'MONTH')
            ->whereNull('deleted_at')
            ->first();
    }

    // Plan is library-wide (shared across branches), matching the tenant-side planView() behaviour.
    public function branchPlans($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);

        // Named branchPlans (not "plans"): AppServiceProvider registers a global
        // View::composer('*', ...) that unconditionally injects a $plans variable
        // (scoped by getLibraryId(), always null for the superadmin/web guard) into
        // every view, silently overwriting a same-named variable set here.
        $branchPlans = Plan::withoutGlobalScopes()
            ->withTrashed()
            ->where('library_id', $branch->library_id)
            ->orderByDesc('id')
            ->get();

        $library = Library::withTrashed()->find($branch->library_id);

        return view('administrator.branch-plans', compact('branch', 'branchPlans', 'library'));
    }

    public function saveBranchPlan(Request $request, $branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);

        $validated = $request->validate([
            'id' => [
                'nullable',
                Rule::exists('plans', 'id')->where(fn ($q) => $q->where('library_id', $branch->library_id)),
            ],
            // CUSTOM ("Custom · N Days", plan_id = days) is accepted only for a plan that is already custom - see below
            'type' => 'required|in:MONTH,YEAR,DAY,WEEK,CUSTOM',
            'plan_id' => [
                'required',
                'integer',
                'min:1',
                'max:3650',
                Rule::unique('plans', 'plan_id')
                    ->where(fn ($q) => $q->where('library_id', $branch->library_id)->where('type', $request->type)->whereNull('deleted_at'))
                    ->ignore($request->id),
            ],
            // total days of a MONTH plan. Libraries store either the base (28 / 30) or the plan's full length
            // (e.g. 60 for 2 months), so any existing value is accepted as it is.
            'monthdays' => 'nullable|integer|min:1|max:3650',
        ], [
            'plan_id.unique' => 'This library already has this plan.',
        ]);

        $plan = !empty($validated['id'])
            ? Plan::withoutGlobalScopes()->withTrashed()->where('library_id', $branch->library_id)->findOrFail($validated['id'])
            : null;
        $wasCustom = $plan && ($plan->type === 'CUSTOM' || (int) $plan->is_custom === 1);
        $isCustom = $validated['type'] === 'CUSTOM';

        if ($isCustom !== $wasCustom) {
            return back()->withInput()->withErrors(['type' => $wasCustom
                ? 'A custom plan stays custom - only its number of days can change.'
                : 'Custom plans are created by the library itself. Choose Day, Week, Month or Year.']);
        }

        $data = [
            'library_id' => $branch->library_id,
            'type' => $validated['type'],
            'plan_id' => $validated['plan_id'],
            'monthdays' => $validated['type'] === 'MONTH' ? ($validated['monthdays'] ?? null) : null,
            'name' => $isCustom
                ? 'Custom · ' . $validated['plan_id'] . ' Day' . ((int) $validated['plan_id'] === 1 ? '' : 's')
                : $validated['plan_id'] . ' ' . $validated['type'],
        ];

        if ($plan) {
            // same rule as the library panel: a plan learners are on keeps its duration
            $isMonthly = (int) $plan->plan_id === 1 && $plan->type === 'MONTH' && ! $plan->trashed();
            if ($isMonthly && ((int) $data['plan_id'] !== 1 || $data['type'] !== 'MONTH')) {
                return back()->withInput()->withErrors(['plan_id' => 'The 1 MONTH plan is required: shift prices are set on it.']);
            }
            $durationChanged = $plan->type !== $data['type']
                || (int) $plan->plan_id !== (int) $data['plan_id']
                || (string) $plan->monthdays !== (string) $data['monthdays'];
            if ($durationChanged && $this->planHasActiveLearners($branch->library_id, $plan->id)) {
                return back()->withInput()->withErrors(['plan_id' => 'This plan cannot be changed because active learners are assigned to it.']);
            }
            $plan->update($data);
        } else {
            // adding a plan that was deleted earlier brings the old one back (its prices and history stay linked)
            $old = Plan::withoutGlobalScopes()->withTrashed()
                ->where('library_id', $branch->library_id)
                ->where('type', $data['type'])
                ->where('plan_id', $data['plan_id'])
                ->whereNotNull('deleted_at')
                ->orderByDesc('id')
                ->first();
            if ($old) {
                $old->restore();
                // learners still on it keep the day count they booked with
                if (! $this->planHasActiveLearners($branch->library_id, $old->id)) {
                    $old->update($data);
                }

                return redirect()->route('library.branch.plans', $branchId)->with('success', 'This plan was deleted earlier, so it has been restored.');
            }
            Plan::create($data);
        }

        return redirect()->route('library.branch.plans', $branchId)->with('success', 'Plan saved successfully.');
    }

    public function deleteBranchPlan($planId)
    {
        $plan = Plan::withoutGlobalScopes()->withTrashed()->findOrFail($planId);

        if ((int) $plan->plan_id === 1 && $plan->type === 'MONTH') {
            return response()->json([
                'status' => false,
                'message' => 'The 1 MONTH plan is required: shift prices are set on it. It cannot be deleted.',
            ], 422);
        }

        if ($this->planHasActiveLearners($plan->library_id, $plan->id)) {
            return response()->json([
                'status' => false,
                'message' => 'This plan cannot be deleted because active learners are assigned to it.',
            ], 422);
        }

        $plan->delete();

        return response()->json(['status' => true, 'message' => 'Plan deleted successfully.']);
    }

    public function branchPlanTypes($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);

        $monthlyPlan = $this->monthlyPlan($branch->library_id);

        // Named branchPlanTypes (not "planTypes"): AppServiceProvider registers a
        // global View::composer('*', ...) that unconditionally injects a $planTypes
        // variable (scoped by getLibraryId(), always null for the superadmin/web
        // guard) into every view, silently overwriting a same-named variable here.
        $branchPlanTypesQuery = PlanType::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereNull('plan_types.deleted_at')
            ->select('plan_types.*')
            ->selectSub(function ($query) use ($branchId) {
                $query->from('learner_detail')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('learner_detail.plan_type_id', 'plan_types.id')
                    ->where('learner_detail.status', 1)
                    ->where('learner_detail.branch_id', $branchId);
            }, 'active_learners_count')
            ->orderBy('id');

        if ($monthlyPlan) {
            // PlanPrice has its own global 'branch' scope keyed off getCurrentBranch(),
            // which is null for the superadmin/web guard - must bypass it here too.
            $branchPlanTypesQuery->with(['price' => fn ($query) => $query->withoutGlobalScopes()
                ->where('plan_id', $monthlyPlan->id)->whereNull('deleted_at')]);
        }

        $branchPlanTypes = $branchPlanTypesQuery->get();
        $operatingHour = DB::table('hour')->where('branch_id', $branchId)->first();

        $library = Library::withTrashed()->find($branch->library_id);
        // shifts of the (not yet live) advanced-shift feature: shown read-only, never saved from here
        $advancedShifts = \App\Http\Controllers\Admin\LibraryManageController::advancedShiftIds($branchPlanTypes);

        return view('administrator.branch-plan-types', compact('branch', 'branchPlanTypes', 'monthlyPlan', 'operatingHour', 'library', 'advancedShifts'));
    }

    /**
     * The whole list of shifts in one submit, saved by the owner's own shiftConfigure() (see LibrarySetupService):
     * a shift left out of the list is removed. Shifts of the advanced-shift feature are never touched from here.
     */
    public function saveBranchPlanTypes(Request $request, $branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::findOrFail($branch->library_id);
        $fail = fn (string $message, array $errors = []) => response()->json(['status' => false, 'message' => $message, 'errors' => (object) $errors], 422);

        $shifts = PlanType::withoutGlobalScopes()->where('branch_id', $branch->id)->get();
        $advancedIds = LibraryManageController::advancedShiftIds($shifts);

        // a library that has no shifts yet follows the owner's order: OTP, payment, branch, shifts
        if ($shifts->whereNull('deleted_at')->isEmpty() && ($reason = $this->setup->blockedReason($library))) {
            return $fail($reason);
        }

        $rows = [];
        foreach ((array) $request->input('plan_types', []) as $i => $row) {
            if (! is_array($row) || in_array((int) ($row['plan_type_id'] ?? 0), $advancedIds, true)) {
                continue;
            }
            foreach (['start_time', 'end_time'] as $k) {
                if (($row[$k] ?? null) === '24:00') {
                    $row[$k] = '00:00';
                }
            }
            $rows[$i] = $row; // indexes stay, so errors point at the right row
        }
        $request->merge(['plan_types' => $rows]);

        $validated = $request->validate([
            'plan_types' => 'required|array|min:1',
            'plan_types.*.plan_type_id' => ['nullable', 'integer', 'distinct', Rule::in($shifts->whereNull('deleted_at')->pluck('id')->all())],
            'plan_types.*.day_type_id' => 'required|integer|in:0,1,2,3,4,5,6,7,8,9,10,11',
            'plan_types.*.custom_plan_type' => 'nullable|required_if:plan_types.*.day_type_id,0|string|max:100',
            'plan_types.*.start_time' => 'required|date_format:H:i',
            'plan_types.*.end_time' => 'required|date_format:H:i',
            'plan_types.*.price' => 'required|numeric|min:0|max:999999.99',
        ], [
            'plan_types.required' => 'Add at least one shift.',
            'plan_types.*.plan_type_id.*' => 'This shift was changed or deleted meanwhile. Reload the page.',
            'plan_types.*.day_type_id.required' => 'Choose the shift type.',
            'plan_types.*.custom_plan_type.required_if' => 'Custom Plan Type Name is required',
            'plan_types.*.start_time.*' => 'Enter the start time.',
            'plan_types.*.end_time.*' => 'Enter the end time.',
            'plan_types.*.price.required' => 'Enter the 1-month price.',
        ]);

        foreach ($validated['plan_types'] as $i => $row) {
            $minutes = Carbon::parse($row['start_time'])->diffInMinutes(Carbon::parse($row['end_time']), false);
            if (($minutes <= 0 ? $minutes + 1440 : $minutes) < 60) {
                return $fail('A shift must be at least 1 hour long.', ["plan_types.$i.end_time" => ['A shift must be at least 1 hour long.']]);
            }
        }

        try {
            $result = $this->setup->saveShifts($library, (int) $branch->id, $validated['plan_types'], $advancedIds);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => false, 'message' => 'The shifts could not be saved. Nothing was changed; please try again.'], 500);
        }
        if (! $result['status']) {
            return $fail($result['message']);
        }

        if ($result['activated']) {
            session()->flash('success', "Set-up complete. {$library->library_name} is active now.");
        }
        // not live yet: back to the library page, where the next step is shown
        $toLibrary = $result['activated'] || (int) $library->status !== 1;

        return response()->json([
            'status' => true,
            'message' => $result['message'],
            'redirect' => $toLibrary ? route('library.show', $library->id) : route('library.branch.plantypes', $branch->id),
        ]);
    }

    public function deleteBranchPlanType($planTypeId)
    {
        $planType = PlanType::withoutGlobalScopes()->withTrashed()->findOrFail($planTypeId);

        if (\App\Http\Controllers\Admin\LibraryManageController::advancedShiftIds([$planType])) {
            return response()->json([
                'status' => false,
                'message' => 'This shift belongs to the advanced-shift setup and cannot be deleted here.',
            ], 422);
        }

        if ($this->branchHasActiveLearnersForPlanType($planType->branch_id, $planType->id)) {
            return response()->json([
                'status' => false,
                'message' => 'This plan type cannot be deleted because active learners are assigned to it.',
            ], 422);
        }

        // for good, like the owner's panel: a soft-deleted shift would stop the owner from adding this type again
        DB::transaction(function () use ($planType) {
            PlanPrice::withoutGlobalScopes()->where('plan_type_id', $planType->id)->forceDelete();
            $planType->forceDelete();
        });

        return response()->json(['status' => true, 'message' => 'Plan type deleted successfully.']);
    }

    public function branchPrices($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::withTrashed()->find($branch->library_id);

        // withoutGlobalScopes() also drops the SoftDeletes scope, so deleted rows are filtered explicitly.
        $prices = PlanPrice::withoutGlobalScopes()
            ->withTrashed()
            ->where('branch_id', $branchId)
            ->with([
                'plan' => fn ($query) => $query->withoutGlobalScopes()->withTrashed(),
                'planType' => fn ($query) => $query->withoutGlobalScopes()->withTrashed(),
            ])
            ->orderByDesc('id')
            ->get();

        // branchPlansForSelect/branchPlanTypesForSelect (not "plans"/"planTypes"): see the
        // note in branchPlans() - AppServiceProvider's global view composer clobbers those names.
        $branchPlansForSelect = Plan::withoutGlobalScopes()->where('library_id', $branch->library_id)->whereNull('deleted_at')
            ->orderByRaw("FIELD(type,'DAY','WEEK','MONTH','YEAR','CUSTOM')")->orderBy('plan_id')->get();
        $branchShifts = PlanType::withoutGlobalScopes()->where('branch_id', $branchId)->whereNull('deleted_at')->orderBy('id')->get();
        // advanced-shift rows (feature not live yet) stay read-only here too
        $advancedShifts = \App\Http\Controllers\Admin\LibraryManageController::advancedShiftIds($branchShifts);
        $branchPlanTypesForSelect = $branchShifts->reject(fn ($s) => in_array((int) $s->id, $advancedShifts, true))->values();

        return view('administrator.branch-prices', compact(
            'branch', 'library', 'prices', 'branchPlansForSelect', 'branchPlanTypesForSelect', 'branchShifts', 'advancedShifts'
        ));
    }

    public function saveBranchPrice(Request $request, $branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);

        $advancedShifts = \App\Http\Controllers\Admin\LibraryManageController::advancedShiftIds(
            PlanType::withoutGlobalScopes()->where('branch_id', $branchId)->whereNull('deleted_at')->get()
        );

        $validated = $request->validate([
            'id' => [
                'nullable', 'integer',
                Rule::exists('plan_prices', 'id')->where(fn ($q) => $q->where('branch_id', $branchId)),
            ],
            'plan_id' => [
                'required', 'integer',
                Rule::exists('plans', 'id')->where(fn ($q) => $q->where('library_id', $branch->library_id)->whereNull('deleted_at')),
            ],
            'plan_type_id' => [
                'required', 'integer',
                Rule::exists('plan_types', 'id')->where(fn ($q) => $q->where('branch_id', $branchId)->whereNull('deleted_at')),
                Rule::notIn($advancedShifts),
            ],
            'price' => 'required|numeric|min:0|max:999999.99',
        ], [
            'plan_id.exists' => 'Choose an active plan of this library.',
            'plan_type_id.exists' => 'Choose an active shift of this branch.',
            'plan_type_id.not_in' => 'Prices of advanced shifts cannot be changed here.',
        ]);

        // one price per plan + shift (deleted prices do not count)
        $duplicate = PlanPrice::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->where('plan_id', $validated['plan_id'])
            ->where('plan_type_id', $validated['plan_type_id'])
            ->whereNull('deleted_at')
            ->when(!empty($validated['id']), fn ($q) => $q->where('id', '!=', $validated['id']))
            ->exists();
        if ($duplicate) {
            return back()->withInput()->withErrors([
                'plan_type_id' => 'This plan already has a price for this shift. Edit that price instead.',
            ]);
        }

        $data = [
            'library_id' => $branch->library_id,
            'branch_id' => $branchId,
            'plan_id' => $validated['plan_id'],
            'plan_type_id' => $validated['plan_type_id'],
            'price' => $validated['price'],
        ];

        if (!empty($validated['id'])) {
            $price = PlanPrice::withoutGlobalScopes()->withTrashed()
                ->where('branch_id', $branchId)
                ->findOrFail($validated['id']);
            if (in_array((int) $price->plan_type_id, $advancedShifts, true)) {
                return back()->withInput()->withErrors(['plan_type_id' => 'Prices of advanced shifts cannot be changed here.']);
            }
            $price->update($data);
        } else {
            $library = Library::withTrashed()->findOrFail($branch->library_id);
            $wasComplete = $this->setup->isReady($library);
            PlanPrice::create($data);
            $this->setup->finishIfReady($library->id, $wasComplete);
        }

        return redirect()->route('library.branch.prices', $branchId)->with('success', 'Plan price saved successfully.');
    }

    public function deleteBranchPrice($priceId)
    {
        $price = PlanPrice::withoutGlobalScopes()->withTrashed()->findOrFail($priceId);

        $shift = PlanType::withoutGlobalScopes()->withTrashed()->find($price->plan_type_id);
        if ($shift && \App\Http\Controllers\Admin\LibraryManageController::advancedShiftIds([$shift])) {
            return response()->json(['status' => false, 'message' => 'Prices of advanced shifts cannot be deleted here.'], 422);
        }

        $price->delete();

        return response()->json(['status' => true, 'message' => 'Plan price deleted successfully.']);
    }

    // getBranchShiftTiming() isn't safe to reuse here: it queries PlanType without
    // withoutGlobalScopes(), and LibraryScope filters by getLibraryId(), which is
    // null for the web/superadmin guard - so it would silently return 0 for every
    // branch instead of throwing. This inlines the same min/max shift-time logic,
    // scoped explicitly by branch_id.
    private function branchShiftTimingForAdmin($branchId): float
    {
        $planTypes = PlanType::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereNull('deleted_at')
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->get();

        if ($planTypes->isEmpty()) {
            return 0;
        }

        $minStart = null;
        $maxEnd = null;

        foreach ($planTypes as $planType) {
            $start = Carbon::parse($planType->start_time);
            $end = Carbon::parse($planType->end_time);

            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }

            $minStart = $minStart ? min($minStart, $start) : $start;
            $maxEnd = $maxEnd ? max($maxEnd, $end) : $end;
        }

        // a day has 24 hours: overnight shifts next to morning ones used to add up to more
        return min(24, round($minStart->diffInMinutes($maxEnd) / 60, 2));
    }

    public function branchSeatHour($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::withTrashed()->findOrFail($branch->library_id);
        $hourRow = DB::table('hour')->where('branch_id', $branch->id)->whereNull('deleted_at')->first();
        $branchFloors = Floor::where('branch_id', $branch->id)->orderBy('floor_no')->get();
        $allow24 = (int) ($hourRow->hour ?? 0) === 24 || $this->allows24Hours($library);

        return view('administrator.branch-seat-hour', compact('branch', 'library', 'hourRow', 'branchFloors', 'allow24'));
    }

    public function saveBranchSeatHour(Request $request, $branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::findOrFail($branch->library_id);

        $validated = $request->validate([
            'seats' => 'required|integer|min:1|max:5000',
            'hour' => 'required|integer|min:1|max:24',
        ]);

        $hourRow = DB::table('hour')->where('branch_id', $branch->id)->whereNull('deleted_at')->first();
        $oldSeats = (int) ($hourRow->seats ?? 0);
        $oldHour = (int) ($hourRow->hour ?? 0);
        $fail = fn ($field, $message) => back()->withInput()->withErrors([$field => $message]);

        if ($validated['seats'] < $oldSeats) {
            return $fail('seats', "Branch seats cannot be decreased. Current seats: {$oldSeats}");
        }

        $shiftTiming = $this->branchShiftTimingForAdmin($branch->id);
        // hours that were already too low may stay while only the seats change
        if ((int) $validated['hour'] !== $oldHour) {
            if ($shiftTiming > 0 && $validated['hour'] < $shiftTiming) {
                return $fail('hour', "Branch operating hours cannot be less than the shift hours ({$shiftTiming}).");
            }
            if ((int) $validated['hour'] === 24 && ! $this->allows24Hours($library)) {
                return $fail('hour', '24 hours is not part of this library\'s plan.');
            }
        }

        // the plan's seat limit, all branches together (an old excess may stay, it just cannot grow)
        if ($validated['seats'] > $oldSeats) {
            $check = $this->setup->asOwner($library, fn () => seatCountValidation($validated['seats'], $branch->id));
            if ($check['success']) {
                return $fail('seats', "The library's plan allows {$check['max_allowed']} seats, but this makes {$check['projected_seats']} seats in all its branches. Upgrade the plan to add more.");
            }
        }

        if ($hourRow) {
            DB::table('hour')->where('id', $hourRow->id)->update($validated + ['updated_at' => now()]);
        } else {
            Hour::create($validated + ['library_id' => $library->id, 'branch_id' => $branch->id]);
        }

        return redirect()->route('library.branch.seatHour', $branch->id)->with('success', 'Seats and operating hours saved.');
    }

    /** All floors of the branch in one submit; same checks as the owner's branch set-up form. */
    public function saveBranchFloors(Request $request, $branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $library = Library::findOrFail($branch->library_id);
        $floors = Floor::where('branch_id', $branch->id)->get()->keyBy('id');

        $request->merge(['floors' => array_filter((array) $request->input('floors', []), fn ($f) => is_array($f)
            && (filled($f['name'] ?? null) || filled($f['from'] ?? null) || filled($f['to'] ?? null)))]);

        $rows = $request->validate([
            'floors' => 'required|array|max:50',
            'floors.*.id' => ['nullable', 'integer', 'distinct', Rule::in($floors->keys()->all())],
            'floors.*.name' => 'required|string|max:255',
            'floors.*.from' => 'required|integer|min:1|max:99999',
            'floors.*.to' => 'required|integer|min:1|max:99999|gte:floors.*.from',
        ], [
            'floors.required' => 'Add at least one floor.',
            'floors.*.id.*' => 'This floor was changed meanwhile. Reload the page.',
            'floors.*.name.required' => 'Floor name is required.',
            'floors.*.from.*' => 'Seat From is required.',
            'floors.*.to.required' => 'Seat To is required.',
            'floors.*.to.gte' => 'Seat To must be ≥ Seat From.',
        ])['floors'];

        $seats = (int) DB::table('hour')->where('branch_id', $branch->id)->whereNull('deleted_at')->value('seats');
        $total = array_sum(array_map(fn ($f) => $f['to'] - $f['from'] + 1, $rows));
        if ($total > $seats) {
            return back()->withInput()->withErrors(['floors' => "Total floor seats ({$total}) cannot exceed branch seats ({$seats})"]);
        }

        $wasComplete = $this->setup->isReady($library);
        DB::transaction(function () use ($rows, $floors, $branch) {
            $no = (int) $floors->max('floor_no');
            $kept = [];
            foreach ($rows as $row) {
                $data = ['name' => $row['name'], 'from_seat' => $row['from'], 'to_seat' => $row['to']];
                if ($floor = $floors->get((int) ($row['id'] ?? 0))) {
                    $floor->update($data);
                } else {
                    $floor = Floor::create($data + ['branch_id' => $branch->id, 'floor_no' => ++$no]);
                }
                $kept[] = $floor->id;
            }
            Floor::where('branch_id', $branch->id)->whereNotIn('id', $kept)->delete();
        });

        $activated = $this->setup->finishIfReady($library->id, $wasComplete);

        return redirect()->to(route('library.branch.seatHour', $branch->id) . '#floors')->with('success', $activated
            ? "Floors saved. Set-up is complete and {$library->library_name} is active now."
            : 'Floors saved.');
    }

    public function editBranch($branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);
        $states = State::where('is_active', 1)->get();
        $cities = City::where('is_active', 1)->where('state_id', $branch->state_id)->get();
        $features = DB::table('features')->whereNull('deleted_at')->get();

        $existingImages = self::imageList($branch->library_images);

        return view('administrator.branch-edit', compact('branch', 'states', 'cities', 'features', 'existingImages'));
    }

    /** Gallery paths as an array. A few old rows hold JSON inside JSON, so a string is decoded once more. */
    private static function imageList($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return array_values(array_filter((array) $value, 'is_string'));
    }

    public function updateBranch(Request $request, $branchId)
    {
        $branch = $this->resolveBranchForAdmin($branchId);

        LibraryContact::keepSaved($request, ['email' => $branch->email, 'mobile' => $branch->mobile]);
        // "02" / "0000" from older forms are plain numbers
        foreach (['token_money', 'locker_amount'] as $k) {
            if (is_string($request->input($k)) && ctype_digit($request->input($k))) {
                $request->merge([$k => ltrim($request->input($k), '0') ?: '0']);
            }
        }
        if (is_string($request->input('library_category'))) {
            $request->merge(['library_category' => strtolower($request->input('library_category')) ?: null]);
        }
        // stricter checks apply to new values; an old value that was not touched can still be saved
        $changed = fn ($key) => (string) $request->input($key) !== (string) $branch->{$key};

        $validated = $request->validate([
            // 'name' is not taken: like in the owner's panel it cannot be changed after the branch is made
            'display_name' => 'required|string|max:255',
            'library_category' => 'nullable|in:public,private',
            'working_days' => 'nullable|string|max:255',
            'mobile' => ['required', 'string', $changed('mobile') ? 'digits:10' : 'max:10'],
            'email' => 'required|email|max:255',
            'library_address' => 'required|string|max:5000',
            'library_zip' => ['required', 'string', $changed('library_zip') ? 'digits:6' : 'max:6'],
            'state_id' => 'required|exists:states,id',
            'city_id' => [
                'required',
                $changed('state_id') || $changed('city_id')
                    ? Rule::exists('cities', 'id')->where('state_id', is_scalar($request->state_id) ? $request->state_id : 0)
                    : 'exists:cities,id',
            ],
            'library_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:200|dimensions:max_width=250,max_height=250',
            'features' => 'nullable|array',
            'features.*' => 'integer',
            'google_map' => 'nullable|required_without_all:longitude,latitude|string|max:20000',
            'description' => 'nullable|string|max:15000',
            'upi_id' => 'nullable|string|max:250',
            'founder_day' => 'nullable|date',
            'fixed_billing_date' => 'nullable|integer|min:1|max:31',
            'longitude' => 'nullable|required_without:google_map|string|max:100',
            'latitude' => 'nullable|required_without:google_map|string|max:100',
            'extend_days' => 'nullable|integer|min:0|max:30',
            'locker_amount' => 'nullable|integer|min:0|max:9999999',
            'token_money' => 'nullable|integer|min:0|max:9999999',
            'library_images' => 'nullable|array|max:4',
            'library_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'deleted_images' => 'nullable|array',
            'deleted_images.*' => 'string',
        ], [
            'mobile.digits' => 'The mobile number must be 10 digits.',
            'library_zip.digits' => 'The PIN code must be 6 digits.',
            'library_logo.max' => 'The logo must be 200 KB or smaller.',
            'library_logo.dimensions' => 'The logo must be 250 × 250 px or smaller.',
            'google_map.required_without_all' => 'Provide a Google Map Embed URL, or fill both Latitude and Longitude.',
            'longitude.required_without' => 'Longitude is required (or paste a Google Map Embed URL instead).',
            'latitude.required_without' => 'Latitude is required (or paste a Google Map Embed URL instead).',
            'city_id.exists' => 'Choose a city of the selected state.',
        ]);
        unset($validated['deleted_images'], $validated['library_images']); // handled below; not plain columns

        $existingImages = self::imageList($branch->library_images);
        $remainingImages = array_values(array_diff($existingImages, (array) $request->input('deleted_images', [])));
        if (count($remainingImages) + count((array) $request->file('library_images', [])) > 4) {
            return back()->withInput()->withErrors(['library_images' => 'A branch can have up to 4 photos. Remove some first.']);
        }

        if ($request->hasFile('library_images')) {
            $uploadedFiles = [];
            foreach ($request->file('library_images') as $file) {
                $newName = 'library_img_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $destinationFolder = public_path('upload/library_images');
                if (!File::exists($destinationFolder)) {
                    File::makeDirectory($destinationFolder, 0777, true);
                }
                $file->move($destinationFolder, $newName);
                $uploadedFiles[] = 'upload/library_images/' . $newName;
            }
        } else {
            $uploadedFiles = [];
        }

        // library_images/features are cast to array on the Branch model, so $branch->library_images
        // is already a decoded array here - and the array we assign back is auto-encoded on save.
        // Written only when a photo was added or removed (removing the last one empties the gallery).
        $finalImages = array_merge($remainingImages, $uploadedFiles);
        if ($finalImages !== $existingImages) {
            $validated['library_images'] = $finalImages ?: null;
        }

        if ($request->hasFile('library_logo')) {
            $logo = $request->file('library_logo');
            $newName = 'library_logo_' . time() . '.' . $logo->getClientOriginalExtension();
            $destinationFolder = public_path('upload/library_logo');
            if (!File::exists($destinationFolder)) {
                File::makeDirectory($destinationFolder, 0777, true);
            }
            $logo->move($destinationFolder, $newName);
            $validated['library_logo'] = 'upload/library_logo/' . $newName;
        }

        $validated['is_profile'] = (($request->longitude && $request->latitude) || $request->google_map) ? 1 : 0;
        $validated['features'] = !empty($validated['features']) ? $validated['features'] : null;

        $branch->update($validated);

        return redirect()->route('library.branches', $branch->library_id)->with('success', 'Branch profile updated successfully.');
    }
}
