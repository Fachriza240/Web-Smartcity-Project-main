<?php

namespace App\Support;

use App\Models\Hki;
use App\Models\User;
use App\Rules\SafeText;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HkiParticipants
{
    public static function rules(): array
    {
        return [
            'participants_present' => ['nullable', 'in:1'],
            'smartcity_contributors' => ['nullable', 'array', 'max:100'],
            'smartcity_contributors.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)],
            'external_contributors' => ['nullable', 'string', 'max:5000', new SafeText],
        ];
    }

    public static function prepare(array $data, Request $request, ?Hki $hki): array
    {
        unset($data['participants_present']);
        if ($request->has('participants_present') || $request->has('smartcity_contributors')) {
            $data['smartcity_contributors'] = array_values(array_unique(array_map('intval', $data['smartcity_contributors'] ?? [])));
        }
        return $data;
    }

    public static function source(string $names, $users): array
    {
        $ids = [];
        $external = [];
        foreach (preg_split('/[,;\r\n]+/u', $names) as $name) {
            $name = trim($name);
            if ($name === '') {
                continue;
            }
            $person = $users->first(fn ($user) => self::key($name) === self::key($user->fullname));
            if ($person) {
                $ids[] = $person->id;
            } else {
                $external[] = $name;
            }
        }
        return ['ids' => array_values(array_unique($ids)), 'external' => implode(', ', array_unique($external)) ?: null];
    }

    private static function key(string $name): string
    {
        $name = preg_replace('/^(?:(?:prof|dr|ir)\.?\s+)+/iu', '', trim($name));
        $name = explode(',', $name)[0];
        $name = preg_split('/\s+(?:S\.|M\.|Ph\.|A\.|B\.)/iu', $name)[0];
        return trim(mb_strtolower(preg_replace('/[^\pL\pM]+/u', ' ', $name)));
    }
}
