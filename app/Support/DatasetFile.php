<?php

namespace App\Support;

class DatasetFile
{
    public static function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $manifest = json_decode(file_get_contents(database_path('seeders/data/dataset_files.json')), true, 512, JSON_THROW_ON_ERROR);
        $path = $manifest[$path] ?? $path;
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            // Drive viewer and folder URLs return HTML rather than an image.
            return parse_url($path, PHP_URL_HOST) === 'drive.google.com' ? null : self::url($path);
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->exists($path) ? self::url($path) : null;
    }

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
