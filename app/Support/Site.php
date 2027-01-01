<?php

namespace App\Support;

/** What the public front page says. The owner changes it from Website page; until then these words are used. */
class Site
{
    /** key => [label on the form, standard words, longest allowed] */
    public const FIELDS = [
        'site_badge' => ['Small line above the headline', 'Meta · TikTok · Google · International payments', 80],
        'site_title' => ['Headline', 'Fund your ad accounts', 80],
        'site_highlight' => ['Headline, coloured part', 'at a very low rate', 80],
        'site_intro' => ['Text under the headline', 'Meta, TikTok and Google ad account funding, and international website payments. Pay in BDT and get an invoice for every top-up.', 300],
        'site_about' => ['About us (shown if filled)', '', 700],
        'site_phone' => ['Mobile number', '', 30],
        'site_telegram' => ['Telegram username', '', 40],
        'site_email' => ['Contact email', '', 190],
        'site_address' => ['Office address', '', 200],
        'site_facebook' => ['Facebook page link', '', 200],
        'site_chat_reply' => ['Live chat automatic reply (sent after a visitor\'s first message)', 'Thank you for your message! We will reply here soon. If it is urgent, text or call us on WhatsApp 01624125810 for an instant response.', 400],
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
