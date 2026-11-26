<?php

namespace App\Support;

class DatasetFile
{
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (filter_var($path, FILTER_VALIDATE_URL) && in_array(parse_url($path, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return $path;
        }

        return asset('storage/' . $path);
    }
}
