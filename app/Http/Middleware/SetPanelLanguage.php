<?php

namespace App\Http\Middleware;

use App\Support\PanelLanguage;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Library panel language: a signed-in library owner or staff member sees the panel in the language
 * the owner picked on Library settings (libraries.panel_language). Everyone else stays on English.
 */
class SetPanelLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        $library = null;
        if (Auth::guard('library')->check()) {
            $library = Auth::guard('library')->user();
        } elseif (Auth::guard('library_user')->check()) {
            $library = getLibrary();
        }

        if ($library) {
            $code = PanelLanguage::normalize($library->panel_language ?? null);
            App::setLocale($code);
            Carbon::setLocale($code);
        }

        return $next($request);
    }
}
