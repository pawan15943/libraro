<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * App settings the mobile APIs send: the value saved in app_settings (admin > App settings),
 * or the server default from AppSettingsSchema while a key has not been saved.
 */
class AppSettings
{
    /** @return array<string, mixed> key => value, every field of the app */
    public static function all(string $app): array
    {
        $stored = self::stored($app);
        $values = [];
        foreach (AppSettingsSchema::fields($app) as $key => $field) {
            $values[$key] = array_key_exists($key, $stored) ? AppSettingsSchema::decode($field, $stored[$key]) : $field['default'];
        }

        return $values;
    }

    /** @return array<string, ?string> raw rows; empty when the table does not exist yet, so the API keeps working */
    private static function stored(string $app): array
    {
        try {
            return DB::table('app_settings')->where('app', $app)->pluck('value', 'key')->all();
        } catch (QueryException $e) {
            return [];
        }
    }
}
