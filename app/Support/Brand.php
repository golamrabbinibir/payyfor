<?php

namespace App\Support;

/**
 * The owner's own pictures. They are kept as files in public/brand, which is not
 * part of the code, so an update never replaces them.
 */
class Brand
{
    public const KINDS = [
        'logo' => ['Website logo', 'Shown at the top of the site, the sign-in pages and bills. A wide PNG with no background looks best.'],
        'favicon' => ['Link / tab logo', 'The small picture beside the address in the browser. Use a square picture.'],
        'support' => ['Support icon', 'The picture on the Live chat button. Use a square picture.'],
        'appicon' => ['Phone app icon', 'The home screen icon. A square PNG, at least 512 × 512.'],
    ];

    public static function dir(): string
    {
        return public_path(config('app.brand_dir', 'brand'));
    }

    public static function file(string $kind): ?string
    {
        foreach (['png', 'jpg', 'webp'] as $type) {
            $path = self::dir() . "/$kind.$type";
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** The owner's own picture, or else the PayyFor one that comes with the code. */
    public static function path(string $kind): ?string
    {
        $standard = public_path("brand-default/$kind.png");

        return self::file($kind) ?? (is_file($standard) ? $standard : null);
    }

    /** With the change time on the end, so a new picture shows at once. */
    public static function url(string $kind): ?string
    {
        $path = self::path($kind);
        $folder = self::file($kind) ? config('app.brand_dir', 'brand') : 'brand-default';

        return $path ? asset($folder . '/' . basename($path)) . '?v=' . filemtime($path) : null;
    }
}
