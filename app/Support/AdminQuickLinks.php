<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Shortcuts shown in the admin top-bar search (web guard only).
 * Each link appears only when its route exists and the admin has the permission
 * its route already checks — the search never shows a page the admin cannot open.
 */
class AdminQuickLinks
{
    /** @return array<int, array{group:string, icon:string, links:array<int, array{label:string, icon:string, url:string, keywords:string}>}> */
    public static function groups(): array
    {
        if (! Auth::guard('web')->check()) {
            return [];
        }

        $user = Auth::guard('web')->user();
        // same rule as DashboardController@index: admin / superadmin roles, or view-dashboard
        $seesDash = $user->hasRole('superadmin') || $user->hasRole('admin') || Gate::allows('has-permission', ['view-dashboard']);
        $can = fn (?string $perm) => $perm === '@dashboard' ? $seesDash : ($perm === null || Gate::allows('has-permission', [$perm]));
        $dash = Route::has('home') ? route('home') : null;

        $groups = [
            ['Library', 'building-2', [
                ['Add library', 'plus', 'library.create', 'add-libraries', 'new create register owner'],
                ['All libraries', 'building-2', 'library', 'manage-libraries', 'list tenants'],
                ['Renewals due', 'calendar-clock', $dash ? $dash . '#dash-renewals' : null, '@dashboard', 'expiring ending plan'],
                ['Win back', 'repeat', $dash ? $dash . '#dash-winback' : null, '@dashboard', 'expired not renewed lapsed'],
            ]],
            ['Calling CRM', 'headset', [
                ['Leads', 'list-checks', 'crm.leads.index', 'crm-view-lead-list', 'crm calls'],
                ['Add lead', 'user-plus', 'crm.leads.create', 'crm-create-leads', 'new crm'],
                ['Follow-ups', 'bell-ring', 'crm.reminders.index', 'crm-view-follow-ups', 'reminders crm'],
                ['Import leads', 'upload', 'crm.import', 'crm-import-leads', 'csv excel crm'],
            ]],
            ['App & content', 'smartphone', [
                ['Send notification', 'send', 'create.notification', 'send-notifications', 'push announce message'],
                ['App banners', 'image', 'admin.app.banners', 'manage-app-banners', 'slider'],
                ['App settings', 'settings', 'admin.app.settings', 'manage-app', 'version force update maintenance'],
                ['Blogs', 'newspaper', 'blogs', 'manage-blogs', 'posts articles'],
                ['Website pages', 'globe', 'page', 'manage-website-pages', 'cms'],
            ]],
            ['Plans & users', 'crown', [
                ['Subscription plans', 'layers', 'admin.subscriptions', 'view-subscriptions', 'pricing packages'],
                ['Admin users', 'user-cog', 'admin.users', 'view-users', 'staff team'],
                ['Roles', 'shield', 'admin.roles', 'view-roles', 'permissions access'],
                ['Demo requests', 'calendar', 'demo.list', 'manage-demo-requests', 'leads enquiry'],
                ['Inquiries', 'inbox', 'inquery.list', 'manage-inquiries', 'contact enquiry'],
            ]],
        ];

        $out = [];
        foreach ($groups as [$group, $icon, $links]) {
            $items = [];
            foreach ($links as [$label, $lIcon, $target, $perm, $keywords]) {
                if (! $target || ! $can($perm)) {
                    continue;
                }
                $url = str_contains($target, '/') ? $target : (Route::has($target) ? route($target) : null);
                if ($url) {
                    $items[] = ['label' => $label, 'icon' => $lIcon, 'url' => $url, 'keywords' => $keywords];
                }
            }
            if ($items) {
                $out[] = ['group' => $group, 'icon' => $icon, 'links' => $items];
            }
        }

        return $out;
    }
}
