<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * admin.save:add-blogs,edit-blogs — for "store/{id?}" routes that both add and edit:
 * without an id the first permission is needed, with an id the second one.
 */
class AdminSavePermission
{
    public function handle(Request $request, Closure $next, string $add, string $edit): Response
    {
        $id = collect($request->route()->parameters())->first();
        Gate::authorize('has-permission', [filled($id) ? $edit : $add]);

        return $next($request);
    }
}
