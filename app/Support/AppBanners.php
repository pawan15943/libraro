<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Slider/image banners of the mobile apps, from app_banners (admin > App Management > Banners). */
class AppBanners
{
    /** Used only while a place has no rows at all (e.g. table not created yet): [title, image under public/] */
    private const DEFAULTS = [
        'library' => [
            'dashboard_slider' => [
                ['Welcome to Libraro', 'img/slider/last_banner_1.webp'],
                ['Quick QR Seat Booking', 'img/slider/last_banner_2.webp'],
                ['Quick QR Attendance', 'img/slider/last_banner_3.webp'],
                ['Libraro top features', 'img/slider/last_banner_4.webp'],
                ['Why fear Libraro is here', 'img/slider/last_banner_5.webp'],
            ],
            'profile_slider' => [
                ['', 'img/slider/topbanner.jpeg'],
            ],
        ],
        'learner' => [
            'home_slider' => [
                ['Welcome to Libraro', 'img/slider/last_banner_1.webp'],
                ['Libraro top features', 'img/slider/last_banner_4.webp'],
                ['Why fear Libraro is here', 'img/slider/last_banner_5.webp'],
            ],
            'profile_slider' => [
                ['', 'img/slider/topbanner.jpeg'],
                ['', 'img/slider/last_banner_4.webp'],
            ],
        ],
    ];

    /**
     * Banners to show today, in order. "tital" is the key the apps already read.
     *
     * @return array<int, array{tital:string, description:string, image:string, link:string}>
     */
    public static function active(string $app, string $slot): array
    {
        try {
            $rows = DB::table('app_banners')->where('app', $app)->where('slot', $slot)
                ->orderBy('sort_order')->orderBy('id')->get();
        } catch (QueryException $e) {
            $rows = collect();
        }

        if ($rows->isEmpty()) {
            return array_map(fn ($b) => self::format($b[0], '', $b[1], ''), self::DEFAULTS[$app][$slot] ?? []);
        }

        $today = now()->toDateString();

        return $rows->filter(fn ($b) => $b->is_active
                && (! $b->start_date || $b->start_date <= $today)
                && (! $b->end_date || $b->end_date >= $today))
            ->map(fn ($b) => self::format($b->title, $b->description, $b->image, $b->link))
            ->values()->all();
    }

    private static function format(?string $title, ?string $description, string $image, ?string $link): array
    {
        return [
            'tital' => (string) $title,
            'description' => (string) $description,
            'image' => asset('public/' . $image),
            'link' => (string) $link,
        ];
    }
}
