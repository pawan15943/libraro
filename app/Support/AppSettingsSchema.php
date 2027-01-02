<?php

namespace App\Support;

/**
 * Fields of the admin "App settings" page, per app.
 *
 * The apps' API reads these through AppSettings: the saved value, or `default` until a field is saved.
 * Keys, business switches (LIBRARY_APP_REQUIRE_YEARLY_PRO, LIBRARY_ACCOUNT_DELETE_ENABLED) and secrets stay in .env.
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
            'youtube'   => ['label' => 'YouTube', 'type' => 'url', 'default' => 'https://www.youtube.com/@Libraroindia'],
            'instagram' => ['label' => 'Instagram', 'type' => 'url', 'default' => 'https://www.instagram.com/libraro.in/'],
            'facebook'  => ['label' => 'Facebook', 'type' => 'url', 'default' => 'https://www.facebook.com/libraro.in'],
            'linkedin'  => ['label' => 'LinkedIn', 'type' => 'url', 'default' => 'https://www.linkedin.com/in/libraro/'],
            'whatsapp'  => ['label' => 'WhatsApp', 'type' => 'url', 'default' => 'https://wa.me/+918114479678'],
        ];

        if ($app === 'library') {
            return [
                'release' => ['label' => 'Version & status', 'fields' => [
                    'android_version' => ['label' => 'Android version', 'type' => 'version', 'default' => (string) config('app.min_versions.android', '1.0.0')],
                    'ios_version'     => ['label' => 'iOS version', 'type' => 'version', 'default' => (string) config('app.min_versions.ios', '1.0.0')],
                    'force_update'    => ['label' => 'Force update', 'type' => 'bool', 'help' => 'Users on an older version must update before they can continue.', 'default' => filter_var(config('app.force_update', false), FILTER_VALIDATE_BOOLEAN)],
                    'maintenance'     => ['label' => 'Maintenance mode', 'type' => 'bool', 'help' => 'The app shows a maintenance screen instead of the dashboard.', 'default' => (bool) config('app.is_maintenance', false)],
                ]],
                'contact' => ['label' => 'Support contact', 'fields' => [
                    'contact_number' => ['label' => 'Support numbers', 'type' => 'list', 'help' => 'One per line.', 'default' => ['+91-8114479678']],
                    'contact_email'  => ['label' => 'Support emails', 'type' => 'list', 'help' => 'One per line.', 'default' => ['support@libraro.in']],
                ]],
                'legal' => ['label' => 'Policy pages', 'fields' => [
                    'privacy_policy'       => ['label' => 'Privacy policy URL', 'type' => 'url', 'default' => 'https://www.libraro.in/privacy-policy'],
                    'terms_and_conditions' => ['label' => 'Terms & conditions URL', 'type' => 'url', 'default' => 'https://www.libraro.in/terms-and-condition'],
                ]],
                'social' => ['label' => 'Social links', 'fields' => $links],
                'about' => ['label' => 'About page', 'fields' => [
                    'about_title' => ['label' => 'Title', 'type' => 'string', 'default' => 'About Libraro'],
                    'about_website' => ['label' => 'Website URL', 'type' => 'url', 'default' => 'https://www.libraro.in'],
                    'about_description' => ['label' => 'Description', 'type' => 'text', 'default' => AppContentDefaults::ABOUT_DESCRIPTION],
                    'about_stats' => ['label' => 'Numbers', 'type' => 'rows', 'columns' => ['label' => 'Label', 'value' => 'Value'], 'default' => AppContentDefaults::ABOUT_STATS],
                ]],
                'support' => ['label' => 'Support page', 'fields' => [
                    'support_title' => ['label' => 'Title', 'type' => 'string', 'default' => 'How can we help you?'],
                    'support_subtitle' => ['label' => 'Subtitle', 'type' => 'string', 'default' => 'Our support team is here to assist you. Connect with us.'],
                    'support_call' => ['label' => 'Call support', 'type' => 'string', 'help' => 'Separate numbers with a comma.', 'default' => '+91-8149476982, +91-9428640636'],
                    'support_mail' => ['label' => 'Mail support', 'type' => 'string', 'default' => 'support@libraro.in'],
                    'support_whatsapp' => ['label' => 'WhatsApp support', 'type' => 'string', 'default' => 'support@libraro.in'],
                    'support_note' => ['label' => 'Note', 'type' => 'text', 'default' => 'We value your time and trust we usually respond in 15-30 min during working hours.'],
                ]],
                'videos' => ['label' => 'Video tutorial page', 'fields' => [
                    'video_title' => ['label' => 'Title', 'type' => 'string', 'default' => 'Video Tutorial'],
                    'video_description' => ['label' => 'Description', 'type' => 'text', 'default' => 'Libraro video tutorials help you understand and use every feature of the platform with ease.'],
                ]],
                'faq' => ['label' => 'FAQ', 'fields' => [
                    'faq_title' => ['label' => 'Title', 'type' => 'string', 'default' => 'Frequently Asked Questions'],
                    'faq_items' => ['label' => 'Questions', 'type' => 'rows', 'columns' => ['question' => 'Question', 'answer' => 'Answer'], 'default' => AppContentDefaults::LIBRARY_FAQ],
                ]],
            ];
        }

        return [
            'release' => ['label' => 'Version & status', 'fields' => [
                'android_version' => ['label' => 'Android version', 'type' => 'version', 'default' => (string) config('app.learner_min_versions.android', '1.0.0')],
                'ios_version'     => ['label' => 'iOS version', 'type' => 'version', 'default' => (string) config('app.learner_min_versions.ios', '1.0.0')],
                'force_update'    => ['label' => 'Force update', 'type' => 'bool', 'help' => 'Users on an older version must update before they can continue.', 'default' => filter_var(config('app.learner_force_update', false), FILTER_VALIDATE_BOOLEAN)],
                'maintenance'     => ['label' => 'Maintenance mode', 'type' => 'bool', 'help' => 'The app shows a maintenance screen instead of the home page.', 'default' => (bool) config('app.learner_is_maintenance', false)],
            ]],
            'contact' => ['label' => 'Support contact', 'fields' => [
                'support_number' => ['label' => 'Support numbers', 'type' => 'list', 'help' => 'One per line.', 'default' => ['+91-8114479678']],
                'support_email'  => ['label' => 'Support emails', 'type' => 'list', 'help' => 'One per line.', 'default' => ['support@libraro.in']],
            ]],
            'legal' => ['label' => 'Website & policy pages', 'fields' => [
                'web_url'              => ['label' => 'Website URL', 'type' => 'url', 'default' => 'https://www.libraro.in'],
                'privacy_policy'       => ['label' => 'Privacy policy URL', 'type' => 'url', 'default' => 'https://www.libraro.in/privacy-policy'],
                'terms_and_conditions' => ['label' => 'Terms & conditions URL', 'type' => 'url', 'default' => 'https://www.libraro.in/terms-and-condition'],
            ]],
            'social' => ['label' => 'Social links', 'fields' => $links],
            'faq' => ['label' => 'FAQ', 'fields' => [
                'faq_items' => ['label' => 'Questions', 'type' => 'rows', 'columns' => ['question' => 'Question', 'answer' => 'Answer', 'category' => 'Category'], 'default' => AppContentDefaults::LEARNER_FAQ],
            ]],
        ];
    }

    /** @return array<string, array> key => field definition, flat */
    public static function fields(string $app): array
    {
        return collect(self::groups($app))->flatMap(fn ($g) => $g['fields'])->all();
    }

    /** show a stored/default value in a form or as text */
    public static function display(array $field, $value): string
    {
        return match ($field['type']) {
            'bool' => $value ? 'On' : 'Off',
            'list' => implode("\n", (array) $value),
            'rows' => count((array) $value) . ' rows',
            default => (string) $value,
        };
    }

    /** decode a stored value to the same PHP type as `default` */
    public static function decode(array $field, ?string $stored)
    {
        return match ($field['type']) {
            'bool' => $stored === '1',
            'list', 'rows' => json_decode((string) $stored, true) ?: [],
            default => (string) $stored,
        };
    }
}
