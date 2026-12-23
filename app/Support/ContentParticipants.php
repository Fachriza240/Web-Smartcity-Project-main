<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Rules\SafeText;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContentParticipants
{
    public static function dosens()
    {
        return User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)->orderBy('fullname')->get(['id', 'fullname', 'nip', 'prodi', 'fakultas']);
    }

    public static function recipientIds(Model $record, ?array $attributes = null): array
    {
        $values = $attributes ?? $record->getAttributes();
        $ids = $attributes === null ? $record->getAttribute('smartcity_contributors') : ($values['smartcity_contributors'] ?? null);
        if (is_string($ids)) {
            $ids = json_decode($ids, true, 512, JSON_THROW_ON_ERROR);
        }
        if ($ids === null && ($record instanceof \App\Models\Publication || $record instanceof \App\Models\Hki)) {
            $normalize = fn ($value) => mb_strtolower(trim(preg_replace('/\s*,\s*/u', ', ', preg_replace('/\s+/u', ' ', (string) $value)), ' ,'));
            $haystack = ', ' . $normalize($values[$record instanceof \App\Models\Hki ? 'pencipta' : 'penulis'] ?? '') . ', ';
            $ids = User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)->get(['id', 'fullname'])
                ->filter(fn ($user) => str_contains($haystack, ', ' . $normalize($user->fullname) . ', '))->pluck('id')->all();
        }
        return array_values(array_unique(array_map('intval', array_filter(array_merge($ids ?? [], [$values['user_id'] ?? null])))));
    }

    public static function rules(): array
    {
        return [
            'participants_present' => ['nullable', 'in:1'],
            'smartcity_contributors' => ['nullable', 'array', 'max:100'],
            'smartcity_contributors.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)],
            'external_contributors' => ['nullable', 'string', 'max:5000', new SafeText],
        ];
    }

    public static function prepare(array $data, Request $request, ?Model $record = null): array
    {
        unset($data['participants_present']);
        if ($request->has('participants_present') || $request->has('smartcity_contributors')) {
            $data['smartcity_contributors'] = array_values(array_unique(array_map('intval', $data['smartcity_contributors'] ?? [])));
        }
        return $data;
    }

    public static function source(string|array $names, $users): array
    {
        $ids = [];
        $external = [];
        foreach ((array) $names as $text) {
            foreach (self::names((string) $text) as $name) {
                $person = $users->first(fn ($user) => self::matches($name, $user->fullname));
                if ($person) {
                    $ids[] = $person->id;
                } else {
                    $external[] = $name;
                }
            }
        }
        $external = self::unique($external);

        return ['ids' => array_values(array_unique($ids)), 'external' => $external ? implode(', ', $external) : null];
    }

    public static function combine(?string $current, array $members, ?string $external, int $limit): ?string
    {
        $current = trim((string) $current);
        $listed = self::names($current);
        $holder = $listed === [] && $current !== '' ? $current : null;
        $separator = str_contains($current, ';') ? '; ' : ', ';
        $result = $holder ? '' : rtrim($current, " ,;\r\n");
        $suffix = $holder ? ', ' . $holder : ''; 
        $people = array_merge(array_map(fn ($name) => self::clean(explode(',', $name)[0]), $members), self::names((string) $external));
        foreach ($people as $person) {
            $person = trim(preg_replace('/\s*\((?:Ketua tim|Mahasiswa)\)/iu', '', $person));
            $known = array_filter($listed, fn ($name) => self::tokens($name) === self::tokens($person)
                || self::matches($name, $person) || self::matches($person, $name) || count(self::unique([$name, $person])) === 1);
            if ($person === '' || $known) {
                continue;
            }
            $next = $result === '' ? $person : $result . $separator . $person;
            if (mb_strlen($next . $suffix) > $limit) {
                break;
            }
            $result = $next;
            $listed[] = $person;
        }

        return $result === '' ? ($current ?: null) : $result . $suffix;
    }

    private const CORRECTIONS = [
        'Afifah Nurul, Mardhiyyah Tita Melia Milyane' => 'Afifah Nurul Mardhiyyah, Tita Melia Milyane',
        'ParameswariKevin' => 'Parameswari; Kevin',
        'ALIT YUNIARGAN dkk' => 'ALIT YUNIARGAN ESKALUSPITA dkk',
        'Marchningrum, A. U.' => 'Marchiningrum, A. U.',
    ];

    private const DEGREE = 'S\.?T|S\.?ST|S\.?Kom|S\.?Si|S\.?E|S\.?Pd(?:\.?\s?Ing)?|S\.?Sos|S\.?I\.?Kom|S\.?Psi|S\.?Sn|S\.?Ds|S\.?H'
        . '|M\.?T(?:\.?I)?|M\.?Kom|M\.?\s?Si|M\.?Sc|M\.?M(?:\.?Pd)?|M\.?Pd|M\.?Ak|M\.?A|M\.?Ds|M\.?Sn|M\.?Psi|M\.?Hum|M\.?Eng|M\.?I\.?Kom|M\.?H'
        . '|Dr\.M|Ph\.?D|D\.?Phil|Ak|CA|OCA|CEA|CITPM|Psikolog';

    private const INSTITUTION = '/\b(?:universitas|university|institut|institute|politeknik|kementerian|dinas|pemerintah|yayasan|PT|CV)\b/iu';

    private static function names(string $text): array
    {
        $text = strtr($text, self::CORRECTIONS);
        $names = [];
        $students = [];
        $text = preg_replace_callback('/\(\s*Mahasiswa\s*:([^)]*)\)\.?/iu', function ($match) use (&$students) {
            foreach (explode(',', $match[1]) as $name) {
                $students[] = self::clean($name . ' (Mahasiswa)');
            }
            return '';
        }, $text);
        $semicolon = str_contains($text, ';');
        $found = [];
        foreach (preg_split('/[;\r\n]+/u', $text) as $piece) {
            $parts = array_values(array_filter(array_map('trim', explode(',', $piece)), fn ($part) => $part !== '' && ! self::isDegree($part)));
            if (count($parts) === 2 && (preg_match('/^(?:\p{Lu}\.\s*)+$/u', $parts[1])
                || ($semicolon && (! preg_match('/\s/u', $parts[0]) || ! preg_match('/\pL{2,}.*\s.*\pL{2,}/u', $parts[1]))))) {
                $parts = [$parts[1] . ' ' . $parts[0]];
            }
            foreach ($parts as $part) {
               array_push($found, ...preg_split('/(?<=\pL{6})\.\s+(?=\p{Lu}\pL{2})/u', $part));
            }
        }
        foreach ($found as $name) {
            $others = (bool) preg_match('/\s*\bdkk\.?\s*$/iu', $name);
            $name = self::clean(preg_replace('/\s*\bdkk\.?\s*$/iu', '', $name));
            if ($name !== '') {
                $names[] = $name;
            }
            if ($others) {
                $names[] = 'dkk.';
            }
        }

        return array_values(array_filter(array_merge($names, $students)));
    }

    private static function clean(string $name): string
    {
        $leader = (bool) preg_match('/^\s*Ketua tim\s*:|\(Ketua tim\)/iu', $name);
        $student = (bool) preg_match('/\(Mahasiswa\)/iu', $name);
        $name = preg_replace('/^\s*Ketua tim\s*:\s*|\([^)]*\)?/iu', ' ', $name);
        $name = preg_replace('/\s*-?\s*\S+@\S+/u', '', $name);
        $name = preg_replace('/^\s*(?:dan|and)\s+/iu', '', $name);
        $name = preg_replace('/^\s*(?:(?:Assoc|Prof|Drs|Dra|Dr|Ir|Eng|-?ing)(?:\.\s*|\s+))+/iu', '', $name);
        $name = preg_replace('/(?:\s+(?:S\.Sos|S\.Kom|S\.Si|S\.Pd|S\.Psi|M\.Kom|M\.Si|M\.Pd|M\.Psi|Ph\.D)\.?)+$/iu', '', $name);
        $name = preg_replace('/(?<=\pL)\d+$/u', '', trim($name));
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $name = preg_replace('/(?<=\pL\pL)\.$/u', '', $name);
        if (preg_match('/^(?:\pL|\p{Lu}{3}|[\d\W]*)$/u', $name)
            || preg_match('/^(?:Tahun|Pemegang hak|Nomor)\b/iu', $name)
            || preg_match(self::INSTITUTION, $name)) {
            return '';
        }
        $words = explode(' ', $name);
        if (count($words) === 2 && mb_strtolower($words[0]) === mb_strtolower($words[1])) {
            $name = $words[0];
        }
        if (preg_match('/\p{Lu}{3}/u', $name) && $name === mb_strtoupper($name)) {
            $name = mb_convert_case($name, MB_CASE_TITLE);
        }

        return $name . ($leader ? ' (Ketua tim)' : '') . ($student ? ' (Mahasiswa)' : '');
    }

    private static function isDegree(string $value): bool
    {
        $value = trim(preg_replace('/\([^)]*\)/u', '', $value));

        return (bool) preg_match('/^(?:(?:' . self::DEGREE . ')\.?\s*)+$/iu', $value);
    }

    private static function unique(array $names): array
    {
        $kept = [];
        foreach ($names as $name) {
            $tokens = self::tokens($name);
            foreach ($kept as $index => $existing) {
                $other = self::tokens($existing);
                $same = levenshtein(implode(' ', $tokens), implode(' ', $other)) <= (count($tokens) > 2 ? 1 : 0);
                if ($same || ! array_diff($tokens, $other)) {
                    if (! str_contains($existing, '(') && preg_match('/\s\([^)]*\)$/u', $name, $role)) {
                        $kept[$index] .= $role[0];
                    }
                    continue 2;
                }
                if (! array_diff($other, $tokens)) {
                    $kept[$index] = $name;
                    continue 2;
                }
            }
            $kept[] = $name;
        }
        $kept = array_values(array_unique($kept));
        if (($index = array_search('dkk.', $kept, true)) !== false) {
            unset($kept[$index]);
            $kept[] = 'dkk.';
        }

        return array_values($kept);
    }

    private static function matches(string $name, string $fullname): bool
    {
        $person = self::tokens(self::clean(explode(',', $fullname)[0]));
        $words = preg_split('/[^\pL\pM]+/u', self::plain($name), -1, PREG_SPLIT_NO_EMPTY);
        $mixed = $name !== mb_strtoupper($name);
        $full = 0;
        $initials = '';
        foreach ($words as $word) {
            if (mb_strlen($word) === 1 || ($mixed && preg_match('/^\p{Lu}{2,3}$/u', $word))) {
                $initials .= mb_strtolower($word);
                continue;
            }
            $word = mb_strtolower($word);
            $index = array_search($word, $person, true);
            if ($index === false) {
                return false;
            }
            unset($person[$index]);
            $full += in_array($word, ['muhammad', 'mohammad'], true) ? 0 : 1;
        }
        foreach (mb_str_split($initials) as $initial) {
            $index = array_key_first(array_filter($person, fn ($token) => str_starts_with($token, $initial)));
            if ($index === null) {
                return false;
            }
            unset($person[$index]);
        }

        return $full > 0 && ($person === [] || $full >= 2);
    }

    private static function tokens(string $name): array
    {
        return preg_split('/[^\pL\pM]+/u', mb_strtolower(self::plain($name)), -1, PREG_SPLIT_NO_EMPTY);
    }

    private static function plain(string $name): string
    {
        return preg_replace(['/\([^)]*\)/u', "/['’`]/u"], '', $name);
    }
}