<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AdminAccessService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UserManagementController extends Controller
{
    // ==========================================
    // USERS MANAGEMENT (web guard; access = admin_user_permissions)
    // ==========================================

    public function __construct(private AdminAccessService $access)
    {
    }

    public function usersIndex()
    {
        // all users: search, filters and paging run in the browser (see data-ax-table)
        $users = User::with('roles')->orderBy('id', 'desc')->get();
        $accessCounts = DB::table('admin_user_permissions')->select('user_id', DB::raw('COUNT(*) AS n'))->groupBy('user_id')->pluck('n', 'user_id');
        $actorIsSuperadmin = $this->access->isSuperadmin(Auth::guard('web')->user());

        return view('administrator.users.index', compact('users', 'actorIsSuperadmin', 'accessCounts'));
    }

    public function usersCreate()
    {
        return view('administrator.users.form', $this->userFormData());
    }

    public function usersEdit($id)
    {
        $user = User::findOrFail($id);
        if ($denied = $this->guardTarget($user, 'edit')) {
            return $denied;
        }

        return view('administrator.users.form', $this->userFormData($user));
    }

    public function usersStore(Request $request, $id = null)
    {
        $actor = Auth::guard('web')->user();
        $user = $id ? User::findOrFail($id) : null;
        if ($user && ($denied = $this->guardTarget($user, 'edit'))) {
            return $denied;
        }
        $isSelf = $user && $user->id === $actor->id;

        $roleNames = $this->assignableRoles()->pluck('name')->all();

        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:191|unique:users,email,' . ($user->id ?? 'NULL'),
            'role'          => ['nullable', 'string', Rule::in($roleNames)],
            'password'      => [$user ? 'nullable' : 'required', ...\App\Services\Admin\AdminLoginService::passwordRule()],
            'status'        => 'nullable|in:0,1',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ], [
            'name.required'     => 'Please enter the user\'s full name.',
            'email.required'    => 'Please enter an email address.',
            'email.email'       => 'Please enter a valid email address.',
            'email.unique'      => 'This email is already used by another admin user.',
            'role.in'           => 'Please choose a valid role.',
            'password.required' => 'Please set a password for the new user.',
        ]);

        $role = $isSelf ? optional($user->roles->first())->name : $request->input('role');
        $makesSuperadmin = $role === AdminAccessService::SUPERADMIN_ROLE;

        if (! $makesSuperadmin && empty($request->input('permissions'))) {
            return back()->withInput($request->except('password'))
                ->withErrors(['permissions' => 'Please tick at least one menu this user can open.']);
        }

        DB::transaction(function () use ($request, &$user, $role, $isSelf) {
            $user = $user ?? new User();
            $user->name = $request->name;
            $user->email = $request->email;
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
                if (Schema::hasColumn('users', 'original_password')) {
                    $user->original_password = $request->password;
                }
            }
            if (Schema::hasColumn('users', 'status') && ! $isSelf) {
                $user->status = (int) $request->input('status', $user->status ?? 1);
            }
            $user->save();

            if (! $isSelf) {
                $user->syncRoles($role ? [$role] : []);
            }

            $this->access->syncUserPermissions(
                $user,
                $role === AdminAccessService::SUPERADMIN_ROLE ? [] : (array) $request->input('permissions', [])
            );
        });

        if ($isSelf) { // own new password: stay signed in here, other devices are logged out
            \App\Services\Admin\AdminLoginService::stampSession($request, $user);
        }

        return redirect()->route('admin.users')->with('success', $id ? 'User updated successfully.' : 'User created successfully.');
    }

    public function usersToggleStatus($id)
    {
        $user = User::findOrFail($id);
        if ($denied = $this->guardTarget($user, 'deactivate', true)) {
            return $denied;
        }
        if (! Schema::hasColumn('users', 'status')) {
            return back()->withErrors(['error' => 'User status is not available yet. Please run the latest database update.']);
        }

        $user->status = ((int) ($user->status ?? 1)) === 1 ? 0 : 1;
        $user->save();

        return back()->with('success', $user->status ? 'User activated.' : 'User deactivated. They can no longer log in.');
    }

    public function usersDestroy($id)
    {
        $user = User::findOrFail($id);
        if ($denied = $this->guardTarget($user, 'delete', true)) {
            return $denied;
        }

        DB::transaction(function () use ($user) {
            DB::table('admin_user_permissions')->where('user_id', $user->id)->delete();
            $user->syncRoles([]);
            $user->delete();
        });

        return redirect()->route('admin.users')->with('success', 'User deleted successfully.');
    }

    /** Data for the add / edit user form. */
    private function userFormData(?User $user = null): array
    {
        $roles = $this->assignableRoles();
        $assignable = $this->access->assignablePermissions();

        return [
            'user'            => $user,
            'roles'           => $roles,
            'roleTemplates'   => $roles->mapWithKeys(fn ($r) => [$r->name => array_values(array_intersect($r->permissions->pluck('name')->all(), $assignable))]),
            'userRole'        => $user ? optional($user->roles->first())->name : '',
            'permissionTree'  => $this->access->permissionTree(),
            'userPermissions' => $user ? $this->access->userPermissions($user) : [],
            'isSelf'          => $user && $user->id === Auth::guard('web')->id(),
        ];
    }

    /** Roles the signed-in admin may give: the superadmin role only by a superadmin. */
    private function assignableRoles()
    {
        $roles = Role::where('guard_name', 'web')->with('permissions')->orderBy('name')->get();
        if (! $this->access->isSuperadmin(Auth::guard('web')->user())) {
            $roles = $roles->reject(fn ($r) => in_array($r->name, [AdminAccessService::SUPERADMIN_ROLE, 'Super Admin'], true))->values();
        }

        return $roles;
    }

    /**
     * Safety rules: only a superadmin may change a superadmin account, and nobody
     * may delete or deactivate their own account. Returns a redirect when not allowed.
     */
    private function guardTarget(User $target, string $action, bool $blockSelf = false)
    {
        $actor = Auth::guard('web')->user();

        if ($blockSelf && $target->id === $actor->id) {
            return redirect()->route('admin.users')->withErrors(['error' => "You cannot {$action} your own account."]);
        }

        if ($this->access->isSuperadmin($target) && ! $this->access->isSuperadmin($actor)) {
            return redirect()->route('admin.users')->withErrors(['error' => "Only a super admin can {$action} a super admin account."]);
        }

        return null;
    }

    // ==========================================
    // ROLES MANAGEMENT (Web Guard Only)
    // ==========================================

    public function rolesIndex()
    {
        $roles = Role::where('guard_name', 'web')->with('permissions')->orderBy('id', 'desc')->get();
        $userCounts = DB::table('model_has_roles')->where('model_type', User::class)
            ->join('users', 'users.id', '=', 'model_has_roles.model_id')->whereNull('users.deleted_at')
            ->select('role_id', DB::raw('COUNT(*) AS n'))->groupBy('role_id')->pluck('n', 'role_id');

        return view('administrator.roles.index', compact('roles', 'userCounts'));
    }

    public function rolesCreate()
    {
        $permissionTree = $this->access->permissionTree();

        return view('administrator.roles.form', compact('permissionTree'));
    }

    public function rolesEdit($id)
    {
        $role = Role::where('guard_name', 'web')->findOrFail($id);
        if ($this->isProtectedRole($role)) {
            return redirect()->route('admin.roles')->withErrors(['error' => 'The super admin role always has full access and cannot be changed.']);
        }
        $permissionTree = $this->access->permissionTree();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('administrator.roles.form', compact('role', 'permissionTree', 'rolePermissions'));
    }

    public function rolesStore(Request $request, $id = null)
    {
        $role = $id ? Role::where('guard_name', 'web')->findOrFail($id) : null;
        if ($role && $this->isProtectedRole($role)) {
            return redirect()->route('admin.roles')->withErrors(['error' => 'The super admin role always has full access and cannot be changed.']);
        }

        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id ?? null),
                Rule::notIn([AdminAccessService::SUPERADMIN_ROLE, 'Super Admin']),
            ],
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string',
        ], [
            'name.required' => 'Please enter a role name.',
            'name.unique'   => 'A role with this name already exists.',
            'name.not_in'   => 'This role name is reserved.',
        ]);

        if ($role) {
            $role->name = $request->name;
            $role->save();
            $msg = 'Role updated successfully.';
        } else {
            $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);
            $msg = 'Role created successfully.';
        }

        $role->syncPermissions(array_values(array_intersect(
            (array) $request->input('permissions', []),
            $this->access->assignablePermissions()
        )));

        return redirect()->route('admin.roles')->with('success', $msg);
    }

    public function rolesDestroy($id)
    {
        $role = Role::where('guard_name', 'web')->findOrFail($id);
        if ($this->isProtectedRole($role)) {
            return redirect()->route('admin.roles')->withErrors(['error' => 'The super admin role cannot be deleted.']);
        }
        $role->delete();

        return redirect()->route('admin.roles')->with('success', 'Role deleted successfully.');
    }

    private function isProtectedRole(Role $role): bool
    {
        return in_array($role->name, [AdminAccessService::SUPERADMIN_ROLE, 'Super Admin'], true);
    }

    // ==========================================
    // PERMISSIONS MANAGEMENT & UNIFORM CRUD (Web Guard Only)
    // ==========================================

    public function permissionsIndex(Request $request)
    {
        $query = Permission::where('guard_name', 'web');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $permissions = $query->orderBy('id', 'asc')->get();
        $userCounts = DB::table('admin_user_permissions')->select('permission_id', DB::raw('COUNT(*) AS n'))->groupBy('permission_id')->pluck('n', 'permission_id');
        $roles = Role::where('guard_name', 'web')->with('permissions')->get();

        return view('administrator.permissions.index', compact('permissions', 'roles', 'userCounts'));
    }

    public function permissionsCreate()
    {
        return view('administrator.permissions.form');
    }

    public function permissionsEdit($id)
    {
        $permission = Permission::where('guard_name', 'web')->findOrFail($id);
        return view('administrator.permissions.form', compact('permission'));
    }

    public function permissionsStore(Request $request, $id = null)
    {
        $permission = $id ? Permission::where('guard_name', 'web')->findOrFail($id) : null;
        $typed = trim((string) $request->name);
        // check the name in the form it is saved ("my page" => "my-page"); an unchanged old name stays as it is
        $formattedName = $permission && $typed === $permission->name ? $typed : strtolower(preg_replace('/\s+/', '-', $typed));
        $request->merge(['name' => $formattedName]);

        $request->validate([
            'name' => ['required', 'string', 'max:191', Rule::unique('permissions', 'name')->where('guard_name', 'web')->ignore($id)],
        ], [
            'name.required' => 'Please enter a permission name.',
            'name.unique' => 'A permission with this name already exists.',
        ]);

        if ($permission) {
            $permission->name = $formattedName;
            $permission->save();
            $msg = 'Permission updated successfully.';
        } else {
            Permission::create([
                'name'       => $formattedName,
                'guard_name' => 'web',
            ]);
            $msg = 'Permission created successfully.';
        }

        return redirect()->route('admin-permissions')->with('success', $msg);
    }

    public function permissionsAssign(Request $request)
    {
        $roleId = $request->role_id;
        $role = Role::where('guard_name', 'web')->findOrFail($roleId);
        $role->syncPermissions(Permission::where('guard_name', 'web')->whereIn('name', (array) $request->input('permissions', []))->get());

        return redirect()->back()->with('success', 'Role permissions updated successfully.');
    }

    public function permissionsDestroy($id)
    {
        $permission = Permission::where('guard_name', 'web')->findOrFail($id);
        DB::table('admin_user_permissions')->where('permission_id', $permission->id)->delete();
        $permission->delete();
        return redirect()->route('admin-permissions')->with('success', 'Permission deleted successfully.');
    }
}
