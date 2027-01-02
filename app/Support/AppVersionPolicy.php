<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Force-update settings of the app (learner or library) a request belongs to. */
class AppVersionPolicy
{
    private static function prefix(Request $request): string
    {
        return $request->is('api/v1/learner/*') ? 'app.learner_' : 'app.';
    }

    public static function forceUpdate(Request $request): bool
    {
        return (bool) config(self::prefix($request) . 'force_update', false);
    }

    public static function minVersion(Request $request, string $platform): string
    {
        return (string) config(self::prefix($request) . "min_versions.{$platform}", '1.0.1');
    }
}
