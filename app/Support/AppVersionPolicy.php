<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Force-update settings of the app (learner or library) a request belongs to. */
class AppVersionPolicy
{
    private static function app(Request $request): string
    {
        return $request->is('api/v1/learner/*') ? 'learner' : 'library';
    }

    public static function forceUpdate(Request $request): bool
    {
        return (bool) AppSettings::all(self::app($request))['force_update'];
    }

    public static function minVersion(Request $request, string $platform): string
    {
        return (string) (AppSettings::all(self::app($request))["{$platform}_version"] ?? '1.0.1');
    }
}
