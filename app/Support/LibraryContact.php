<?php

namespace App\Support;

use App\Services\AdminAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin panel: phone numbers and e-mails of libraries, branches and CRM leads. The super admin sees them in
 * full; others need "view-full-mobile" / "view-full-email" on their role (card "Contact details" on the
 * Role form), and without it get 9xxx5xxx10 / rxxxh@gmail.com. Always mask on the server with these methods,
 * so the real value never reaches the browser (page source, search, pop-ups, JSON).
 */
class LibraryContact
{
    public static function seesMobile(): bool
    {
        return self::holds('view-full-mobile');
    }

    public static function seesEmail(): bool
    {
        return self::holds('view-full-email');
    }

    private static function holds(string $permission): bool
    {
        $user = Auth::guard('web')->user();
        $access = app(AdminAccessService::class);

        return $user && ($access->isSuperadmin($user) || $access->has($user, $permission));
    }

    /** $field is a form / column name: email, mobile, library_mobile … */
    private static function sees(string $field): bool
    {
        return str_contains($field, 'mail') ? self::seesEmail() : self::seesMobile();
    }

    public static function mobile(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || self::seesMobile()) {
            return $value ?: null;
        }
        $d = preg_replace('/\D/', '', $value);

        return strlen($d) < 8 ? 'xxxxxxxxxx' : $d[0] . 'xxx' . $d[4] . str_repeat('x', strlen($d) - 7) . substr($d, -2);
    }

    public static function email(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || self::seesEmail()) {
            return $value ?: null;
        }
        [$name, $domain] = array_pad(explode('@', $value, 2), 2, '');

        return mb_substr($name, 0, 1) . 'xxx' . (mb_strlen($name) > 2 ? mb_substr($name, -1) : '') . ($domain !== '' ? '@' . $domain : '');
    }

    /** Value for an edit field: the saved one for who may see it; for others only what they typed themselves. */
    public static function input(string $field, ?string $saved): string
    {
        $old = (string) old($field, self::sees($field) ? $saved : '');

        return ! self::sees($field) && $old === (string) $saved ? '' : $old;
    }

    /** Someone who sees a masked value leaves the field empty to keep it: put the saved value back before validating. */
    public static function keepSaved(Request $request, array $saved): void
    {
        $request->merge(array_filter($saved, fn ($v, $field) => ! self::sees($field) && filled($v) && ! $request->filled($field), ARRAY_FILTER_USE_BOTH));
    }
}
