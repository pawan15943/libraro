<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\LibraryUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Which master records the library panel may read, save or delete.
 *
 * The master screens send the model name and id from the browser, so both are
 * checked here: only the models below, only the fields their forms have, and
 * only records of the logged-in library (staff: of their assigned branches).
 */
class MasterRecordAccess
{
    /** Model => fields its master form may save. */
    private const FIELDS = [
        'Plan'          => ['library_id', 'plan_id', 'type', 'monthdays', 'name'],
        'PlanType'      => ['library_id', 'branch_id', 'name', 'day_type_id', 'start_time', 'end_time', 'slot_hours', 'image'],
        'PlanPrice'     => ['library_id', 'branch_id', 'plan_id', 'plan_type_id', 'price'],
        'Hour'          => ['library_id', 'branch_id', 'hour', 'seats'],
        'Floor'         => ['branch_id', 'name', 'floor_no', 'from_seat', 'to_seat'],
        'Branch'        => ['extend_days', 'locker_amount', 'token_money'],
        'Exam'          => ['name'],
        'Expense'       => ['name'],
        'BooksCategory' => ['library_id', 'category_name', 'sub_category_name'],
    ];

    /** Permissions of which a staff user needs any one (same names as the menu and the app API). */
    private const STAFF_PERMISSIONS = [
        'Plan'          => ['Add Plan Master', 'Add Plan'],
        'PlanType'      => ['Add Plan Type Master', 'Add Plan Type'],
        'PlanPrice'     => ['Add Plan Price Master', 'Add Plan Price'],
        'Hour'          => ['Add Operating Hours', 'Add Library Seats'],
        'Floor'         => ['Add Floor Master', 'Add Floor'],
        'Branch'        => ['Edit Branch', 'Add Branch Master', 'Add Extend Days', 'Add Locker Amount ', 'Add Token Money'],
        'Exam'          => ['Add Exam Master', 'Add Exam'],
        'Expense'       => ['Add Expense Master', 'Add Expense'],
        'BooksCategory' => ['Book Category'],
    ];

    /** Lists shared by all libraries (their tables have no library_id). */
    private const SHARED = ['Exam', 'Expense'];

    public function isMaster(?string $name): bool
    {
        return isset(self::FIELDS[$name]);
    }

    public function onlyFormFields(string $name, array $data): array
    {
        $data = array_intersect_key($data, array_flip(self::FIELDS[$name]));

        if (in_array('library_id', self::FIELDS[$name], true)) {
            $data['library_id'] = getLibraryId();
        }

        return $data;
    }

    /** Owners manage every master; staff need one of the matching permissions. */
    public function canManage(string $name): bool
    {
        return ! Auth::guard('library_user')->check()
            || collect(self::STAFF_PERMISSIONS[$name] ?? [])
                ->contains(fn ($permission) => Gate::allows('has-permission', $permission));
    }

    public function canUseBranch($branchId): bool
    {
        return in_array((int) $branchId, $this->branchIds(), true);
    }

    /** The record, only when it belongs to the current library / staff user. */
    public function find(string $name, $id, bool $withTrashed = false): ?Model
    {
        if (! $id || ! $this->isMaster($name)) {
            return null;
        }

        $class = 'App\\Models\\' . $name;
        $query = $class::withoutGlobalScopes()->whereKey($id);

        if (! $withTrashed && method_exists($class, 'trashed')) {
            $query->whereNull('deleted_at');
        }

        if (in_array($name, self::SHARED, true)) {
            return $query->first();
        }

        match ($name) {
            'Plan', 'BooksCategory' => $query->where('library_id', getLibraryId()),
            'Branch' => $query->whereIn('id', $this->branchIds()),
            default => $query->whereIn('branch_id', $this->branchIds()),
        };

        return $query->first();
    }

    /** A staff account of the current library; only the owner may delete one. */
    public function findStaff($id): ?LibraryUser
    {
        if (! Auth::guard('library')->check()) {
            return null;
        }

        return LibraryUser::withTrashed()->where('library_id', getLibraryId())->find($id);
    }

    private function branchIds(): array
    {
        if (Auth::guard('library_user')->check()) {
            $assigned = libraryUserBranchIds(Auth::guard('library_user')->user());
            if ($assigned) {
                return $assigned;
            }
        }

        return Branch::withTrashed()->where('library_id', getLibraryId())
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
