<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SanitizeInput
{
    private const ARRAY_FIELDS = [
        'sdgs',
        'smart_city_pillars',
        'smartcity_contributors',
        'gallery',
        'perbandingan',
    ];

    private const SECRET_FIELDS = [
        'password',
        'password_confirmation',
        'current_password',
        'password_konfirmasi',
    ];

    private const MAX_QUERY_LENGTH = 255;

    public function handle(Request $request, Closure $next)
    {
        $query = [];

        foreach ($request->query->all() as $key => $value) {
            if (is_array($value)) {
                continue;
            }

            $query[$key] = is_string($value)
                ? mb_substr(mb_scrub($value, 'UTF-8'), 0, self::MAX_QUERY_LENGTH)
                : $value;
        }

        $request->query->replace($query);

        if (! $request->isMethodSafe()) {
            $source = $request->isJson() ? $request->json() : $request->request;
            $input = [];

            foreach ($source->all() as $key => $value) {
                $input[$key] = $this->clean((string) $key, $value);
            }

            $source->replace($input);
        }

        return $next($request);
    }

    private function clean(string $key, mixed $value): mixed
    {
        if (is_array($value)) {
            return in_array($key, self::ARRAY_FIELDS, true) ? $this->scrub($value) : null;
        }

        return in_array($key, self::SECRET_FIELDS, true) ? $value : $this->scrub($value);
    }

    private function scrub(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->scrub($item), $value);
        }

        return is_string($value) ? mb_scrub($value, 'UTF-8') : $value;
    }
}