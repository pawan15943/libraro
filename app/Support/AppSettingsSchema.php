<?php

namespace App\Support;

/**
 * Fields of the admin "App settings" page, per app.
 *
 * `live` is the value the app's API sends today (same expressions as
 * Api\V1\Auth\LibraryAuthController::setting and LearnerAuthController::setting).
 * The API is not changed: it does not read app_settings yet.
 */
class AppSettingsSchema
{
    public const APPS = ['library' => 'Library app', 'learner' => 'Learner app'];

    /** sample files the library app downloads (fixed URLs in the API) */
    public const SAMPLES = [
        'master.csv'  => 'Master import sample',
        'learner.csv' => 'Learner import sample',
    ];

    /** @return array<string, array{label:string, fields:array<string, array>}> */
    public static function groups(string $app): array
    {
        $links = [
            'youtube'   => ['label' => 'YouTube', 'type' => 'url', 'live' => 'https://www.youtube.com/@Libraroindia'],
            'instagram' => ['label' => 'Instagram', 'type' => 'url', 'live' => 'https://www.instagram.com/libraro.in/'],
            'facebook'  => ['label' => 'Facebook', 'type' => 'url', 'live' => 'https://www.facebook.com/libraro.in'],
            'linkedin'  => ['label' => 'LinkedIn', 'type' => 'url', 'live' => 'https://www.linkedin.com/in/libraro/'],
            'whatsapp'  => ['label' => 'WhatsApp', 'type' => 'url', 'live' => 'https://wa.me/+918114479678'],
        ];

        if ($app === 'library') {
            return [
                'release' => ['label' => 'Version & status', 'fields' => [
                    'android_version' => ['label' => 'Android version', 'type' => 'version', 'live' => (string) config('app.min_versions.android', '1.0.0')],
                    'ios_version'     => ['label' => 'iOS version', 'type' => 'version', 'live' => (string) config('app.min_versions.ios', '1.0.0')],
                    'force_update'    => ['label' => 'Force update', 'type' => 'bool', 'help' => 'Users on an older version must update before they can continue.', 'live' => filter_var(config('app.force_update', false), FILTER_VALIDATE_BOOLEAN)],
                    'maintenance'     => ['label' => 'Maintenance mode', 'type' => 'bool', 'help' => 'The app shows a maintenance screen instead of the dashboard.', 'live' => filter_var(env('APP_MAINTENANCE') ?? config('app.is_maintenance', false), FILTER_VALIDATE_BOOLEAN)],
                ]],
                'contact' => ['label' => 'Support contact', 'fields' => [
                    'contact_number' => ['label' => 'Support numbers', 'type' => 'list', 'help' => 'One per line.', 'live' => ['+91-8114479678']],
                    'contact_email'  => ['label' => 'Support emails', 'type' => 'list', 'help' => 'One per line.', 'live' => ['support@libraro.in']],
                ]],
                'legal' => ['label' => 'Policy pages', 'fields' => [
                    'privacy_policy'       => ['label' => 'Privacy policy URL', 'type' => 'url', 'live' => 'https://www.libraro.in/privacy-policy'],
                    'terms_and_conditions' => ['label' => 'Terms & conditions URL', 'type' => 'url', 'live' => 'https://www.libraro.in/terms-and-condition'],
                ]],
                'social' => ['label' => 'Social links', 'fields' => $links],
            ];
        }

        return [
            'release' => ['label' => 'Version & status', 'fields' => [
                'android_version' => ['label' => 'Android version', 'type' => 'version', 'live' => (string) config('app.learner_min_versions.android', '1.0.0')],
                'ios_version'     => ['label' => 'iOS version', 'type' => 'version', 'live' => (string) config('app.learner_min_versions.ios', '1.0.0')],
                'force_update'    => ['label' => 'Force update', 'type' => 'bool', 'help' => 'Users on an older version must update before they can continue.', 'live' => filter_var(config('app.learner_force_update', false), FILTER_VALIDATE_BOOLEAN)],
                'maintenance'     => ['label' => 'Maintenance mode', 'type' => 'bool', 'help' => 'The app shows a maintenance screen instead of the home page.', 'live' => filter_var(env('APP_LEARNER_MAINTENANCE') ?? config('app.is_maintenance', false), FILTER_VALIDATE_BOOLEAN)],
            ]],
            'contact' => ['label' => 'Support contact', 'fields' => [
                'support_number' => ['label' => 'Support numbers', 'type' => 'list', 'help' => 'One per line.', 'live' => ['+91-8114479678']],
                'support_email'  => ['label' => 'Support emails', 'type' => 'list', 'help' => 'One per line.', 'live' => ['support@libraro.in']],
            ]],
            'legal' => ['label' => 'Website & policy pages', 'fields' => [
                'web_url'              => ['label' => 'Website URL', 'type' => 'url', 'live' => 'https://www.libraro.in'],
                'privacy_policy'       => ['label' => 'Privacy policy URL', 'type' => 'url', 'live' => 'https://www.libraro.in/privacy-policy'],
                'terms_and_conditions' => ['label' => 'Terms & conditions URL', 'type' => 'url', 'live' => 'https://www.libraro.in/terms-and-condition'],
            ]],
            'social' => ['label' => 'Social links', 'fields' => $links],
        ];
    }

    /** @return array<string, array> key => field definition, flat */
    public static function fields(string $app): array
    {
        return collect(self::groups($app))->flatMap(fn ($g) => $g['fields'])->all();
    }

    /** show a stored/live value in a form or as text */
    public static function display(array $field, $value): string
    {
        return match ($field['type']) {
            'bool' => $value ? 'On' : 'Off',
            'list' => implode("\n", (array) $value),
            default => (string) $value,
        };
    }

    /** decode a stored value to the same PHP type as `live` */
    public static function decode(array $field, ?string $stored)
    {
        return match ($field['type']) {
            'bool' => $stored === '1',
            'list' => json_decode((string) $stored, true) ?: [],
            default => (string) $stored,
        };
    }
}
