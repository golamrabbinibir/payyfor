<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Phone notifications. They arrive whether or not the app is open. */
class Push
{
    /** Only the push services of the browsers; the address comes from the visitor's browser. */
    public const HOSTS = '/(^|\.)(fcm\.googleapis\.com|android\.googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com)$/';

    public static function allowed(string $endpoint): bool
    {
        return str_starts_with($endpoint, 'https://') && preg_match(self::HOSTS, (string) parse_url($endpoint, PHP_URL_HOST)) === 1;
    }

    /** [private PEM, public point], made the first time it is needed and kept with the settings. */
    public static function keys(): array
    {
        $private = Setting::get('push_private');
        $public = Setting::get('push_public');
        if ($private && $public) {
            return [Crypt::decryptString($private), WebPush::unb64($public)];
        }
        [$pem, $point] = WebPush::newKeys();
        Setting::put('push_private', Crypt::encryptString($pem));
        Setting::put('push_public', WebPush::b64($point));

        return [$pem, $point];
    }

    /** Sent after the page has answered, so saving never waits for it and never fails because of it. */
    public static function send(?User $user, string $title, string $body, string $url): void
    {
        if (! $user || ! $user->active) {
            return;
        }
        defer(fn () => self::deliver($user->id, $title, $body, $url));
    }

    public static function deliver(int $userId, string $title, string $body, string $url): void
    {
        try {
            $subscriptions = DB::table('push_subscriptions')->where('user_id', $userId)->get();
            if ($subscriptions->isEmpty()) {
                return;
            }
            [$private, $public] = self::keys();
            $message = json_encode(compact('title', 'body', 'url'));
            $contact = str_starts_with((string) config('app.url'), 'https://') ? config('app.url') : 'mailto:' . config('mail.from.address');
        } catch (Throwable $e) {
            report($e);

            return;
        }

        foreach ($subscriptions as $row) {
            try {
                if (! self::allowed($row->endpoint)) {
                    continue;
                }
                $response = Http::timeout(6)->withoutRedirecting()->withHeaders([
                    'Authorization' => WebPush::authorization($row->endpoint, $private, $public, $contact),
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => '86400',
                    'Urgency' => 'high',
                ])->withBody(WebPush::encrypt($message, WebPush::unb64($row->p256dh), WebPush::unb64($row->auth)), 'application/octet-stream')
                    ->post($row->endpoint);
                // The phone removed the app or withdrew permission.
                if (in_array($response->status(), [404, 410], true)) {
                    DB::table('push_subscriptions')->where('id', $row->id)->delete();
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    public static function forget(int $userId): void
    {
        DB::table('push_subscriptions')->where('user_id', $userId)->delete();
    }
}
