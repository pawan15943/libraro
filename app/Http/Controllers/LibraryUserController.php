<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LibraryUser;
use App\Models\PermissionCategory;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Auth;
use DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;

class LibraryUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */

     public function index()
     {
        // Owners manage the whole team, whichever branch is open right now; each card shows its branches
        $users = LibraryUser::where('library_id', getLibraryId())
            ->with(['permissions:id,name,permission_category_id', 'roles:id,name'])
            ->orderByDesc('status')->orderBy('name')->get();

        // Branch names and the plan's permissions are loaded once for every card
        $branchNames = Branch::where('library_id', getLibraryId())->pluck('name', 'id');
        $planPermissions = $this->planPermissions();
        $planPermissionIds = $planPermissions->pluck('id')->all();

        foreach ($users as $user) {
            $user->branch_names = collect((array) $user->branch_id)->map(fn ($id) => $branchNames[$id] ?? null)->filter()->values()->all();
            $granted = $user->permissions->whereIn('id', $planPermissionIds);
            $user->access_count = $granted->count();
            $user->access_by_category = $granted->groupBy('permission_category_id')->map->count();
        }

        $categoryNames = PermissionCategory::pluck('name', 'id');
        $total_user = $users->count();
        $active_user = $users->where('status', 1)->count();
        $inactive_user = $users->where('status', 0)->count();
        $plan_permission_count = count($planPermissionIds);

        return view('library_users.index', compact('users', 'categoryNames', 'total_user', 'active_user', 'inactive_user', 'plan_permission_count'));
     }

    // What each predefined staff role is for (the role is a label; permissions are given per person)
    public const ROLE_INFO = [
        'admin_user' => ['Admin', 'Runs the desk day to day', 'crown'],
        'library_manager' => ['Manager', 'Looks after learners and fees', 'user-cog'],
        'swapper' => ['Seat swapper', 'Moves learners between seats', 'arrow-left-right'],
    ];

    /** Predefined staff roles, view only, with how many staff hold each. */
    public function roles()
    {
        $roles = Role::where('guard_name', 'library_user')->orderBy('id')->get();
        $staff = LibraryUser::where('library_id', getLibraryId())->with('roles:id,name')->get(['id', 'name', 'status']);
        $byRole = $staff->groupBy(fn ($u) => optional($u->roles->first())->name);

        return view('library_users.roles', [
            'roles' => $roles,
            'byRole' => $byRole,
            'roleInfo' => self::ROLE_INFO,
        ]);
    }

    /** Every permission in the library's plan, by category, view only. */
    public function permissionList()
    {
        $permissions = $this->planPermissions();
        $categoryNames = PermissionCategory::pluck('name', 'id');
        $grouped = $permissions->sortBy('name')->groupBy('permission_category_id')
            ->sortBy(fn ($g, $catId) => $categoryNames[$catId] ?? 'zzz');

        return view('library_users.permission-list', [
            'grouped' => $grouped,
            'categoryNames' => $categoryNames,
            'total' => $permissions->count(),
        ]);
    }

    /** Permissions included in the library's plan: the most a staff member can be given. */
    private function planPermissions()
    {
        $library = Auth::guard('library')->user() ?? Auth::user();
        $subscription = $library ? Subscription::find($library->library_type) : null;

        return $subscription ? $subscription->permissions()->get(['permissions.id', 'permissions.name', 'permissions.permission_category_id']) : collect();
    }

    public function create($id = null){
         $editUser = null;

        if ($id) {
            // ✅ Load roles as well for edit mode
            $editUser = LibraryUser::where('library_id', getLibraryId())->findOrFail($id);
            $editUser->load('roles');
        }

        $subscription = Subscription::find(Auth::user()->library_type);

        $groupedPermissions = collect();

        if ($subscription) {
            $permissions = $subscription->permissions()->get();

            $groupedPermissions = $permissions->groupBy('permission_category_id')->map(function ($group) {
                return $group->pluck('id', 'name');
            });
        }


         $branches = Branch::where('library_id', getLibraryId())->orderByDesc('status')->orderBy('name')->get();
         if ($branches->isEmpty()) {
             return redirect()->route('branch.create')->with('error', __('No branch found. Please create a branch first before adding users.'));
         }

         $roles = Role::where('guard_name', 'library_user')->get();
         
         return view('library_users.create', compact('branches', 'groupedPermissions', 'editUser', 'roles'));
     }

    public function store(Request $request)
    {
        $activeBranches = Branch::where('library_id', getLibraryId())->where('status', 1)->pluck('id')->toArray();
        if (empty($activeBranches)) {
            return response()->json([
                'success' => false,
                'message' => __('No active branch found. Please create and activate a branch first before adding users.'),
            ], 422);
        }

        // Same value however it was typed: email trimmed and lower case, mobile as its last 10 digits
        // (a pasted "+91 98765 43210" or "098765 43210" still works)
        $mobile = preg_replace('/\D/', '', (string) $request->input('mobile'));
        if (strlen($mobile) > 10 && preg_match('/^(91|0)/', $mobile)) {
            $mobile = substr($mobile, -10);
        }
        $request->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name'))),
            'email' => strtolower(trim((string) $request->input('email'))),
            'mobile' => $mobile,
        ]);
        $id = $request->filled('id') ? (int) $request->id : null;
        // only this library's own staff can be edited
        if ($id && !LibraryUser::where('library_id', getLibraryId())->whereKey($id)->exists()) {
            return response()->json(['success' => false, 'message' => __('This staff member was not found.')], 404);
        }
        $emailChanged = !$id || strtolower((string) LibraryUser::where('library_id', getLibraryId())->whereKey($id)->value('email')) !== $request->email;

        $request->validate([
            'name' => 'required|string|max:255',
            // a removed staff member's email can be used again; an owner's sign in email can't
            // (the owner account is tried first at sign in, so the staff member could never get in)
            'email' => ['required', 'email', 'max:255',
                Rule::unique('library_users', 'email')->ignore($id)->whereNull('deleted_at'),
                ...($emailChanged ? [Rule::unique('libraries', 'email')->whereNull('deleted_at')] : [])],
            'password' => $id ? 'nullable|min:6|confirmed' : 'required|min:6|confirmed',
            'password_confirmation' => $id ? 'nullable' : 'required',
            'branch' => 'required|array|min:1',
            'branch.*' => 'integer|in:' . implode(',', $activeBranches),
            'mobile' => ['required', 'digits:10', 'regex:/^[6-9]\d{9}$/'],
            'role' => 'required|string|exists:roles,name,guard_name,library_user',
            'profile_picture' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1024',
        ],
        [
            'name.required' => __('Enter their name.'),
            'email.required' => __('Enter their email. They sign in with it.'),
            'email.email' => __('Enter a valid email, e.g. name@example.com.'),
            'email.unique' => __('This email is already used by another account. Use a different one.'),
            'mobile.required' => __('Enter their mobile number.'),
            'mobile.digits' => __('Enter a 10 digit mobile number.'),
            'mobile.regex' => __('This doesn\'t look like a mobile number. It should start with 6, 7, 8 or 9.'),
            'password.required' => __('Set a password for them.'),
            'password.min' => __('Use at least 6 characters.'),
            'password.confirmed' => __('The two passwords do not match.'),
            'password_confirmation.required' => __('Type the password again.'),
            'branch.required' => __('Please select at least one branch.'),
            'branch.min' => __('Please select at least one branch.'),
            'branch.*.in' => __('The selected branch is invalid or inactive.'),
            'role.required' => __('Choose a role.'),
            'role.exists' => __('Choose a role from the list.'),
            'profile_picture.image' => __('The photo must be a JPG, PNG or WEBP image.'),
            'profile_picture.mimes' => __('The photo must be a JPG, PNG or WEBP image.'),
            'profile_picture.max' => __('The photo must be 1 MB or smaller.'),
        ]
        );

        DB::beginTransaction();

        try {
            $data = $request->only('name', 'email', 'mobile');

            if ($request->filled('branch')) {
                $data['branch_id'] = $request->branch;
            }
            // $data['library_id'] = auth()->guard('library')->id();

            $data['library_id'] = getLibraryId();

            if ($request->filled('password')) {
                $data['password'] = bcrypt($request->password);
                  $data['original_password']=$request->password;
            }
            if ($request->hasFile('profile_picture')) {
                $file = $request->file('profile_picture');
                $filePath = $file->store('user_profile_picture', 'public');
                $data['profile_picture'] = $filePath;
            }


            // Create or update LibraryUser
            $user = LibraryUser::updateOrCreate(['id' => $id], $data);

            if (!$user) {
                throw new \Exception(__('User creation failed'));
            }

             // ✅ Assign role instead of permissions
            $user->syncRoles([$request->role]);
            //    $user->permissions()->sync($request->permissions); 


            DB::commit();

            // A new staff member has no access yet, so the next step is choosing it
            $isNew = !$id;

            return response()->json([
                'success' => true,
                'redirect' => $isNew ? route('library-users.permissions', ['user' => $user->id, 'new' => 1]) : route('library-users.index'),
                'message' => $isNew ? __(':name is added. Now choose what they can do.', ['name' => $user->name]) : __('Staff details saved.'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error saving library user: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'redirect'=>route('library-users.index'),
                'message' => __('Something went wrong. Please try again later.'),
            ], 500);
        }
    }
        
    public function editPermissions($id)
    {
        $user = LibraryUser::with('permissions:id')->where('library_id', getLibraryId())->findOrFail($id);

        $planPermissions = $this->planPermissions();
        $groupedPermissions = $planPermissions->groupBy('permission_category_id')->map(fn ($g) => $g->pluck('id', 'name'));
        $categoryNames = PermissionCategory::pluck('name', 'id');
        $planIds = $planPermissions->pluck('id');

        // Teammates whose access can be copied in one tap
        $teammates = LibraryUser::where('library_id', getLibraryId())->where('id', '!=', $user->id)
            ->with('permissions:id')->orderBy('name')->get()
            ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'ids' => $t->permissions->pluck('id')->intersect($planIds)->values()])
            ->filter(fn ($t) => $t['ids']->isNotEmpty())->values();

        return view('library_users.permissions', compact('user', 'groupedPermissions', 'categoryNames', 'teammates'));
    }

    public function updatePermissions(Request $request, $id)
    {
        $user = LibraryUser::where('library_id', getLibraryId())->findOrFail($id);

        // Only permissions the library's plan includes can be given
        $allowed = $this->planPermissions()->pluck('id')->all();
        $ids = array_values(array_intersect(array_map('intval', (array) $request->input('permissions', [])), $allowed));
        $user->permissions()->sync($ids);

        return redirect()->route('library-users.index')->with('success', __('Permission saved for :name.', ['name' => $user->name]));
    }

     public function toggleStatus($id)
     {
         $user = LibraryUser::where('library_id', getLibraryId())->findOrFail($id);
         $user->status = !$user->status;
         $user->save();

         return response()->json([
             'status' => (int) $user->status,
             'message' => $user->status ? __(':name can sign in again.', ['name' => $user->name]) : __(':name can no longer sign in.', ['name' => $user->name]),
         ]);
     }
     

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LibraryUser $libraryUser)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LibraryUser $libraryUser)
    {
        //
    }
}
