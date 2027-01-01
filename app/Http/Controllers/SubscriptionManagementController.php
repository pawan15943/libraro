<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\PermissionCategory;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubscriptionManagementController extends Controller
{
    // ==========================================
    // SUBSCRIPTIONS LIST VIEW
    // ==========================================

    public function subscriptionsIndex(Request $request)
    {
        $query = Subscription::withTrashed()->with('permissions');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $subscriptions = $query->orderBy('id', 'desc')->paginate(15);

        // usage per plan: libraries on it and payments made for it (decides whether it may be deleted)
        $ids = $subscriptions->pluck('id');
        $libraryCounts = DB::table('libraries')->whereIn('library_type', $ids)->whereNull('deleted_at')
            ->select('library_type', DB::raw('COUNT(*) AS n'))->groupBy('library_type')->pluck('n', 'library_type');
        $paymentCounts = DB::table('library_transactions')->whereIn('subscription', $ids)
            ->select('subscription', DB::raw('COUNT(*) AS n'))->groupBy('subscription')->pluck('n', 'subscription');

        return view('administrator.subscriptions.index', compact('subscriptions', 'libraryCounts', 'paymentCounts'));
    }

    // ==========================================
    // CREATE SUBSCRIPTION FORM
    // ==========================================

    public function subscriptionsCreate()
    {
        // Fetch library permissions grouped strictly by Permission Category
        $categories = PermissionCategory::with(['permissions' => function($q) {
            $q->where('guard_name', 'library')->orderBy('name', 'asc');
        }])->get();

        $uncategorized = Permission::where('guard_name', 'library')
            ->where(function($q) {
                $q->whereNull('permission_category_id')->orWhere('permission_category_id', 0);
            })->orderBy('name', 'asc')->get();

        return view('administrator.subscriptions.form', compact('categories', 'uncategorized'));
    }

    // ==========================================
    // EDIT SUBSCRIPTION FORM
    // ==========================================

    public function subscriptionsEdit($id)
    {
        $subscription = Subscription::withTrashed()->findOrFail($id);

        // Fetch library permissions grouped strictly by Permission Category
        $categories = PermissionCategory::with(['permissions' => function($q) {
            $q->where('guard_name', 'library')->orderBy('name', 'asc');
        }])->get();

        $uncategorized = Permission::where('guard_name', 'library')
            ->where(function($q) {
                $q->whereNull('permission_category_id')->orWhere('permission_category_id', 0);
            })->orderBy('name', 'asc')->get();

        $assignedPermissions = $subscription->permissions()->pluck('permissions.id')->toArray();

        return view('administrator.subscriptions.form', compact('subscription', 'categories', 'uncategorized', 'assignedPermissions'));
    }

    // ==========================================
    // STORE / UPDATE SUBSCRIPTION WITH PERMISSIONS
    // ==========================================

    public function subscriptionsStore(Request $request, $id = null)
    {
        $request->validate([
            'name'                  => ['required', 'string', 'max:191', Rule::unique('subscriptions', 'name')->ignore($id)],
            'monthly_fees'          => 'required|numeric|min:0|max:9999999',
            'yearly_fees'           => 'nullable|numeric|min:0|max:9999999',
            'three_monthly_fees'    => 'nullable|numeric|min:0|max:9999999',
            'six_monthly_fees'      => 'nullable|numeric|min:0|max:9999999',
            'two_yearly_fees'       => 'nullable|numeric|min:0|max:9999999',
            'slash_price'              => 'nullable|integer|min:0|max:9999999',
            'three_monthly_slash_price' => 'nullable|integer|min:0|max:9999999',
            'six_monthly_slash_price'  => 'nullable|integer|min:0|max:9999999',
            'yearly_slash_price'       => 'nullable|integer|min:0|max:9999999',
            'two_yearly_slash_price'   => 'nullable|integer|min:0|max:9999999',
            'max_seats'             => 'nullable|integer|min:0|max:1000000',
            'max_branches'          => 'nullable|integer|min:0|max:100000',
            'plan_description'      => 'nullable|string|max:255',
            'permissions'           => 'nullable|array',
            'permissions.*'         => ['integer', Rule::exists('permissions', 'id')->where('guard_name', 'library')],
        ], [
            'name.unique' => 'Another plan already has this name (it may be inactive).',
        ]);

        $existing = $id ? Subscription::withTrashed()->findOrFail($id) : null;
        // An empty fee box keeps the plan's current fee (new plans: 0). Earlier the form had no
        // 3 / 6 / 24-month boxes, so every save reset those fees to 0.
        $fee = fn ($key) => $request->filled($key) ? $request->input($key) : ($existing->{$key} ?? 0);

        $data = [
            'name'               => $request->name,
            'monthly_fees'       => $request->monthly_fees,
            'yearly_fees'        => $fee('yearly_fees'),
            'three_monthly_fees' => $fee('three_monthly_fees'),
            'six_monthly_fees'   => $fee('six_monthly_fees'),
            'two_yearly_fees'    => $fee('two_yearly_fees'),
            'max_seats'          => $request->max_seats,
            'max_branches'       => $request->max_branches,
            'plan_description'   => (string) $request->plan_description, // column is NOT NULL
        ];

        // struck-through "old" prices: saved only when the form sends them (an empty box clears it)
        foreach (['slash_price', 'three_monthly_slash_price', 'six_monthly_slash_price', 'yearly_slash_price', 'two_yearly_slash_price'] as $col) {
            if ($request->has($col)) {
                $data[$col] = $request->input($col);
            }
        }

        if ($existing) {
            $subscription = $existing;
            $subscription->update($data);
            $msg = 'Subscription plan updated successfully.';
        } else {
            $subscription = Subscription::create($data);
            $msg = 'Subscription plan created successfully.';
        }

        // Sync selected permissions in pivot table
        if ($request->has('permissions')) {
            $subscription->permissions()->sync($request->permissions);
        } else {
            $subscription->permissions()->detach();
        }

        return redirect()->route('admin.subscriptions')->with('success', $msg);
    }

    // ==========================================
    // TOGGLE ACTIVE / INACTIVE STATUS
    // ==========================================

    public function subscriptionsToggleStatus($id)
    {
        $subscription = Subscription::withTrashed()->findOrFail($id);
        if ($subscription->trashed()) {
            $subscription->restore();
            $msg = 'Subscription plan activated.';
        } else {
            $subscription->delete();
            $msg = 'Subscription plan deactivated.';
        }

        return redirect()->back()->with('success', $msg);
    }

    // ==========================================
    // DELETE SUBSCRIPTION PLAN
    // ==========================================

    public function subscriptionsDestroy($id)
    {
        $subscription = Subscription::withTrashed()->findOrFail($id);

        // never remove a plan that libraries or payments still point to - deactivate it instead
        $libraries = DB::table('libraries')->where('library_type', $id)->count();
        $payments = DB::table('library_transactions')->where('subscription', $id)->count();
        if ($libraries || $payments) {
            return redirect()->route('admin.subscriptions')->with('error',
                '"' . $subscription->name . '" is in use (' . $libraries . ' libraries, ' . $payments . ' payments), so it cannot be deleted. Deactivate it instead.');
        }

        $subscription->permissions()->detach();
        $subscription->forceDelete();

        return redirect()->route('admin.subscriptions')->with('success', 'Subscription plan deleted permanently.');
    }
}
