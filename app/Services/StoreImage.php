<?php

namespace App\Services;

class StoreImage
{
    public static function url(?string $path, ?string $fallback = null): ?string
    {
        if (preg_match('~^https?://~i', (string) $path)) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', rawurldecode((string) $path)), '/');
        $path = preg_replace('~^(public/|storage/app/public/|storage/)+~', '', $path);
        if ($path && !str_contains($path, '..') && !str_contains($path, "\0")) {
            if (preg_match('~^[a-zA-Z0-9 _./-]+\.(png|jpe?g|jfif|webp|gif|avif)$~i', $path)
                && is_file(storage_path('app/public/'.$path))) {
                return asset('storage/'.str_replace(' ', '%20', $path));
            }
            $file = basename($path);
            foreach (["storage/$path", $path, "assets/assets/products/$file", "assets/assets/$file"] as $candidate) {
                if (is_file(public_path($candidate))) {
                    return asset(str_replace(' ', '%20', $candidate));
                }
            }
        }

        return $fallback ? asset($fallback) : null;
    }
}
