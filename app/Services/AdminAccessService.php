<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;

/**
 * Admin panel (web guard) access, built from the admin sidebar menus:
 * - the permission tree shown on the Add/Edit User and Role forms,
 * - the set of permissions an admin user may be given,
 * - the first page an admin user is allowed to open (used after login).
 * Library owners, staff, learners and the API never go through this class.
 */
class AdminAccessService
{
    public const SUPERADMIN_ROLE = 'superadmin';

    /**
     * Action permissions that have no menu of their own, shown inside their module's card.
     * Each one needs the module's "view" permission, so ticking it also ticks that one.
     */
    private const MODULE_ACTIONS = [
        'view-subscriptions' => [
            'requires' => 'view-subscriptions',
            'actions' => [
                'manage-subscriptions' => 'Add, edit, switch off and delete plans',
            ],
        ],
        'crm-' => [
            'requires' => 'crm-view-leads',
            'actions' => [
                'crm-view-all-leads' => 'See all leads (not only assigned ones)',
                'crm-create-leads' => 'Add leads',
                'crm-edit-leads' => 'Edit leads and change stage',
                'crm-delete-leads' => 'Delete leads',
                'crm-assign-leads' => 'Assign leads to agents',
                'crm-export-leads' => 'Export leads',
                'crm-log-calls' => 'Log calls',
                'crm-send-messages' => 'Send WhatsApp / SMS',
                'crm-manage-reminders' => 'Add and close follow-ups',
            ],
        ],
    ];

    public function isSuperadmin(?User $user): bool
    {
        return $user !== null && ($user->hasRole(self::SUPERADMIN_ROLE) || $user->hasRole('Super Admin'));
    }

    /** Active admin sidebar menus: top-level items with their active children. */
    public function menus(): Collection
    {
        return Menu::where('status', 1)
            ->where('guard', 'web')
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('status', 1)->where('guard', 'web')])
            ->orderBy('order')
            ->get();
    }

    /**
     * Permission tree for the user / role forms: one card per top-level menu.
     * Each card holds one checkbox per distinct permission (menus sharing a
     * permission are listed together), plus the module's extra actions.
     *
     * @return array<int, array{title:string, icon:?string, items:array<int, array{permission:string, label:string, requires:?string}>}>
     */
    public function permissionTree(): array
    {
        $existing = Permission::where('guard_name', 'web')->pluck('name')->flip();
        $tree = [];
        $seen = [];

        foreach ($this->menus() as $menu) {
            $nodes = $menu->children->count() ? $menu->children : collect([$menu]);
            $items = [];

            foreach ($nodes as $node) {
                $perm = trim((string) $node->has_permissions);
                if ($perm === '' || ! isset($existing[$perm]) || isset($seen[$perm])) {
                    if ($perm !== '' && isset($items[$perm])) {
                        $items[$perm]['label'] .= ', ' . $node->name;
                    }
                    continue;
                }
                $seen[$perm] = true;
                $items[$perm] = ['permission' => $perm, 'label' => $node->name, 'requires' => null];
            }

            foreach (self::MODULE_ACTIONS as $prefix => $module) {
                $belongs = collect(array_keys($items))->contains(fn ($p) => str_starts_with($p, $prefix));
                if (! $belongs) {
                    continue;
                }
                foreach ($module['actions'] as $perm => $label) {
                    if (isset($existing[$perm]) && ! isset($seen[$perm])) {
                        $seen[$perm] = true;
                        $items[$perm] = ['permission' => $perm, 'label' => $label, 'requires' => $module['requires']];
                    }
                }
            }

            if ($items) {
                $tree[] = ['title' => $menu->name, 'icon' => $menu->icon, 'items' => array_values($items)];
            }
        }

        return $tree;
    }

    /** Every permission that can be given to an admin user. */
    public function assignablePermissions(): array
    {
        return collect($this->permissionTree())->pluck('items')->flatten(1)->pluck('permission')->all();
    }

    /** Permissions given directly to an admin user. */
    public function userPermissions(User $user): array
    {
        return DB::table('admin_user_permissions')
            ->join('permissions', 'permissions.id', '=', 'admin_user_permissions.permission_id')
            ->where('admin_user_permissions.user_id', $user->id)
            ->pluck('permissions.name')
            ->all();
    }

    /** Replace an admin user's permissions with the given names (unknown names are ignored). */
    public function syncUserPermissions(User $user, array $names): void
    {
        $names = array_values(array_intersect($names, $this->assignablePermissions()));
        $ids = Permission::where('guard_name', 'web')->whereIn('name', $names)->pluck('id');

        DB::transaction(function () use ($user, $ids) {
            DB::table('admin_user_permissions')->where('user_id', $user->id)->delete();
            $now = now();
            DB::table('admin_user_permissions')->insert($ids->map(fn ($id) => [
                'user_id' => $user->id,
                'permission_id' => $id,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });
    }

    /**
     * First admin page this user may open, in sidebar order; null when none.
     */
    public function firstAllowedUrl(User $user): ?string
    {
        foreach ($this->menus() as $menu) {
            $nodes = $menu->children->count() ? $menu->children : collect([$menu]);
            foreach ($nodes as $node) {
                // Skip the dashboard itself (/home sends users here, so it would loop)
                // and menus without a permission (those are not an assigned page).
                if ($node->url === 'home' || trim((string) $node->has_permissions) === '') {
                    continue;
                }
                if ($node->url && Route::has($node->url)
                    && Gate::forUser($user)->allows('has-permission', [$node->has_permissions])) {
                    return route($node->url);
                }
            }
        }

        return null;
    }
}
