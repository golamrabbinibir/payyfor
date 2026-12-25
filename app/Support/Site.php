<?php

namespace App\Support;

/** What the public front page says. The owner changes it from Website page; until then these words are used. */
class Site
{
    /** key => [label on the form, standard words, longest allowed] */
    public const FIELDS = [
        'site_badge' => ['Small line above the headline', 'Meta · TikTok · Google · USA ACH', 80],
        'site_title' => ['Headline', 'Fund your ad accounts', 80],
        'site_highlight' => ['Headline, coloured part', 'without the hassle', 80],
        'site_intro' => ['Text under the headline', 'Tell us the ad account and the amount. We add the funds, and you see every top-up, bill and invoice in your own account.', 300],
        'site_stat1_number' => ['Number 1, e.g. 200+ (shown if filled)', '', 12],
        'site_stat1_label' => ['Number 1 means', 'Happy clients', 30],
        'site_stat2_number' => ['Number 2', '', 12],
        'site_stat2_label' => ['Number 2 means', 'Top-ups done', 30],
        'site_stat3_number' => ['Number 3', '', 12],
        'site_stat3_label' => ['Number 3 means', 'Years of service', 30],
        'site_about' => ['About us (shown if filled)', '', 700],
        'site_phone' => ['Mobile number', '', 30],
        'site_whatsapp' => ['WhatsApp number (with 880…)', '', 20],
        'site_telegram' => ['Telegram username', '', 40],
        'site_email' => ['Contact email', '', 190],
        'site_address' => ['Office address', '', 200],
        'site_facebook' => ['Facebook page link', '', 200],
        'site_clients_title' => ['Client list heading', 'Our clients', 60],
    ];

    public static function text(string $key): string
    {
        return trim((string) Setting::get($key)) ?: self::FIELDS[$key][1];
    }

    /** [['id', 'name', 'file' => picture name or null, 'url' => link or null]] */
    public static function clients(): array
    {
        return array_values((array) json_decode(Setting::get('site_clients', '[]'), true));
    }

    public static function saveClients(array $clients): void
    {
        Setting::put('site_clients', json_encode(array_values($clients)));
    }

    public static function logoDir(): string
    {
        return Brand::dir() . '/clients';
    }

    public static function logoUrl(array $client): ?string
    {
        return $client['file'] && is_file(self::logoDir() . '/' . $client['file'])
            ? asset(config('app.brand_dir', 'brand') . '/clients/' . $client['file']) : null;
    }
}
