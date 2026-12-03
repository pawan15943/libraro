<?php

namespace App\Support;

/**
 * Language of the library panel (owner + staff screens): menus, buttons and on-screen messages.
 * Chosen by the owner on Library settings and stored on libraries.panel_language.
 * Receipts, PDFs, SMS / WhatsApp texts and the learner portal stay in English.
 *
 * Strings are translated with __('English text') against lang/{code}.json; a string missing
 * there falls back to English, so screens can be translated one at a time.
 */
class PanelLanguage
{
    public const DEFAULT = 'en';

    /** code => [native name, English name, Noto font family for the script or null] */
    public const LIST = [
        'en' => ['English', 'English', null],
        'hi' => ['हिन्दी', 'Hindi', 'Noto Sans Devanagari'],
        'gu' => ['ગુજરાતી', 'Gujarati', 'Noto Sans Gujarati'],
        'ta' => ['தமிழ்', 'Tamil', 'Noto Sans Tamil'],
        'pa' => ['ਪੰਜਾਬੀ', 'Punjabi', 'Noto Sans Gurmukhi'],
    ];

    public static function codes(): array
    {
        return array_keys(self::LIST);
    }

    public static function normalize(?string $code): string
    {
        $code = strtolower(trim((string) $code));

        return array_key_exists($code, self::LIST) ? $code : self::DEFAULT;
    }

    /** Google Fonts family for the current locale's script, or null for English. */
    public static function font(?string $code = null): ?string
    {
        return self::LIST[self::normalize($code ?? app()->getLocale())][2];
    }

    /**
     * A locale's JSON dictionary (default: the current one), for the panel's JavaScript (toasts,
     * dialogs). Empty for English.
     */
    public static function dictionary(?string $code = null): array
    {
        $code = $code ?? app()->getLocale();
        if ($code === self::DEFAULT) {
            return [];
        }
        static $cache = [];
        if (!isset($cache[$code])) {
            $file = lang_path($code . '.json');
            $cache[$code] = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
        }

        return $cache[$code];
    }

    /** public/lang/{code}.js, built by `php artisan panel-lang:js`. */
    public static function scriptPath(string $code): string
    {
        return public_path('lang/' . $code . '.js');
    }

    /**
     * URL of the current locale's built dictionary script, or null when there is none or it is older
     * than lang/{code}.json (the layout then puts the dictionary inline).
     */
    public static function scriptUrl(): ?string
    {
        $code = app()->getLocale();
        if ($code === self::DEFAULT) {
            return null;
        }
        $js = self::scriptPath($code);
        $json = lang_path($code . '.json');
        if (!is_file($js) || (is_file($json) && filemtime($json) > filemtime($js))) {
            return null;
        }

        return asset('public/lang/' . $code . '.js') . '?v=' . filemtime($js);
    }
}
