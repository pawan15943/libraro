<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;

/**
 * Admin panel (web guard) access, built from the admin sidebar menus:
 * - the permission tree shown on the Role form,
 * - the set of permissions a role may be given,
 * - the first page an admin user is allowed to open (used after login).
 * Library owners, staff, learners and the API never go through this class.
 */
class AdminAccessService
{
    public const SUPERADMIN_ROLE = 'superadmin';

    /** @var \WeakMap<User, array<string, int>>|null names each user holds, read once per request */
    private static ?\WeakMap $held = null;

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

    /** Does this admin user hold the permission (from their role)? Super admins are not handled here. */
    public function has(User $user, string $name): bool
    {
        self::$held ??= new \WeakMap();
        self::$held[$user] ??= array_flip($this->userPermissions($user));

        return isset(self::$held[$user][$name]);
    }

    /**
     * Permission tree for the role form: one card per top-level menu, one item per menu in it
     * (menus sharing a permission are listed together) with the actions of its page (AdminPermissions).
     *
     * @return array<int, array{title:string, icon:?string, items:array<int, array{permission:string, label:string, requires:?string, actions:array<string, string>}>}>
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
                $items[$perm] = [
                    'permission' => $perm,
                    'label' => $node->name,
                    'requires' => AdminPermissions::needs($perm),
                    'actions' => array_intersect_key(AdminPermissions::ACTIONS[$perm] ?? [], $existing->all()),
                ];
            }

            if ($items) {
                $tree[] = ['title' => $menu->name, 'icon' => $menu->icon, 'items' => array_values($items)];
            }
        }

        foreach (AdminPermissions::SHOWN as $title => $names) {
            if ($names = array_intersect_key($names, $existing->all())) {
                $tree[] = ['title' => $title, 'icon' => null, 'items' => array_map(
                    fn ($name) => ['permission' => $name, 'label' => $names[$name], 'requires' => null, 'actions' => []],
                    array_keys($names)
                )];
            }
        }

        return $tree;
    }

    /** permission name => ['module' => 'Masters', 'menu' => 'Festivals', 'action' => 'Edit' or null], in menu order. */
    public function permissionLabels(): array
    {
        $out = [];
        foreach ($this->permissionTree() as $card) {
            foreach ($card['items'] as $item) {
                if (isset(AdminPermissions::SHOWN[$card['title']][$item['permission']])) {
                    $out[$item['permission']] = ['module' => $card['title'], 'menu' => $card['title'], 'action' => $item['label']];
                    continue;
                }
                $at = ['module' => $card['title'], 'menu' => $item['label']];
                $out[$item['permission']] = $at + ['action' => null];
                foreach ($item['actions'] as $name => $label) {
                    $out[$name] = $at + ['action' => $label];
                }
            }
        }

        return $out;
    }

    /** Every permission that can be given to a role. */
    public function assignablePermissions(): array
    {
        return array_keys($this->permissionLabels());
    }

    /**
     * What $actor may save when the role form is sent with $asked for a role that has $current now:
     * an action always brings the menu it needs, and a person who is not a super admin can only
     * give or take permissions they hold themselves (the others stay as they were).
     */
    public function allowedSet(?User $actor, array $asked, array $current = []): array
    {
        $all = $this->assignablePermissions();
        foreach ($asked as $name) {
            while ($name = is_string($name) ? AdminPermissions::needs($name) : null) {
                $asked[] = $name;
            }
        }
        $own = $this->isSuperadmin($actor) ? $all : array_intersect($all, $this->userPermissions($actor));

        return array_values(array_unique([
            ...array_intersect($asked, $own),
            ...array_diff(array_intersect($current, $all), $own),
        ]));
    }

    /** Permissions of the user's role: the only place an admin user's access comes from. */
    public function userPermissions(User $user): array
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'roles.id')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('model_has_roles.model_type', $user->getMorphClass())
            ->where('model_has_roles.model_id', $user->id)
            ->where('roles.guard_name', 'web')
            ->where('permissions.guard_name', 'web')
            ->distinct()
            ->pluck('permissions.name')
            ->all();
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
