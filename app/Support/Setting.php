<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Small owner settings kept in the database, so they are changed from the site and not in files. */
class Setting
{
    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            return DB::table('settings')->where('key', $key)->value('value') ?? $default;
        } catch (\Throwable) {
            // Before the table exists (first install) the site must still start.
            return $default;
        }
    }

    public static function put(string $key, ?string $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
    }

    /** The notices shown to customers at the top of every page. */
    public static function topMessages(): array
    {
        return array_values(array_filter((array) json_decode(self::get('top_messages', '[]'), true)));
    }

    /** Uses the mail account saved on the Settings page in place of the one in .env. */
    public static function applyMail(): void
    {
        $host = self::get('mail_host');
        if (! $host) {
            return;
        }

        try {
            $password = ($stored = self::get('mail_password')) ? Crypt::decryptString($stored) : null;
        } catch (\Throwable) {
            $password = null;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.scheme' => self::get('mail_security') === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) self::get('mail_port', '587'),
            'mail.mailers.smtp.username' => self::get('mail_username'),
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.timeout' => 20,
            'mail.from.address' => self::get('mail_from_address'),
            'mail.from.name' => self::get('mail_from_name', config('app.name')),
        ]);
        if ($reply = self::get('mail_reply_to')) {
            config(['mail.reply_to' => ['address' => $reply, 'name' => self::get('mail_from_name', config('app.name'))]]);
        }

        // A mailer built earlier in this request would still hold the old account.
        app('mail.manager')->forgetMailers();
    }
}
