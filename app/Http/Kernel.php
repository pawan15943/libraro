<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
      
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\NoCacheMiddleware::class,
        \App\Http\Middleware\LoggerMiddleware::class,
        
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            // must stay first: picks the portal session cookie before the session starts
            \App\Http\Middleware\UsePortalSession::class,
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            // library panel language (owner's choice on Library settings)
            \App\Http\Middleware\SetPanelLanguage::class,
            // signed-in pages: no indexing / translation, and bots copying the portal are slowed down
            \App\Http\Middleware\ProtectPortalPages::class,
            \App\Http\Middleware\LoadMenus::class,
            // pages the owner switched off on Show / Hide Options (App\Support\FeatureToggles)
            \App\Http\Middleware\BlockHiddenFeatures::class,
        ],

       'api' => [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\NormalizeApiValidationStatus::class,
        ],

    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used instead of class names to conveniently assign middleware to routes and groups.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'is_admin' => \App\Http\Middleware\IsAdmin::class,
        'license.check' => \App\Http\Middleware\LicenseCheck::class,
        // Add Spatie middleware
        'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        'load.menus' => \App\Http\Middleware\LoadMenus::class,
        'no-cache' => \App\Http\Middleware\NoCacheMiddleware::class,
        'log.requests' => \App\Http\Middleware\LoggerMiddleware::class,
        'auth.library_or_user' => \App\Http\Middleware\AuthenticateLibraryOrUser::class,
        // plan feature of the library panel: library.can:Student Quiz
        'library.can' => \App\Http\Middleware\LibraryPlanPermission::class,
        'verified.library' => \App\Http\Middleware\EnsureLibraryEmailIsVerified::class,
        'check.app.version' => \App\Http\Middleware\CheckAppVersion::class,
        'enforce.guard' => \App\Http\Middleware\EnforceSingleGuard::class,
        'api_key' => \App\Http\Middleware\ApiKeyMiddleware::class,
        'api_security' => \App\Http\Middleware\ApiSecurityMiddleware::class,
        'device.check' => \App\Http\Middleware\CheckDeviceHeader::class,
        'library.owner' => \App\Http\Middleware\LibraryOwnerOnly::class,
        'library_user.active' => \App\Http\Middleware\EnsureLibraryUserActive::class,
        'portal' => \App\Http\Middleware\UsePortalSession::class,
    ];

    /**
     * The priority-sorted list of middleware.
     *
     * Forces API security validation to run BEFORE user authentication.
     *
     * @var array<int, class-string|string>
     */
    protected $middlewarePriority = [
        \App\Http\Middleware\ApiKeyMiddleware::class,
        \App\Http\Middleware\ApiSecurityMiddleware::class,
        \App\Http\Middleware\CheckDeviceHeader::class,
        \App\Http\Middleware\UsePortalSession::class,
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \App\Http\Middleware\Authenticate::class,
        \Illuminate\Routing\Middleware\ThrottleRequests::class,
        \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class,
        \Illuminate\Session\Middleware\AuthenticateSession::class,
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
        \Illuminate\Auth\Middleware\Authorize::class,
    ];
}
