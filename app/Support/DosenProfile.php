<?php

namespace App\Support;

use App\Rules\SafeText;

class DosenProfile
{
    public const FIELDS = [
        'status_keanggotaan' => ['Status keanggotaan', 'J'],
        'jfa' => ['Jabatan Fungsional Akademik (JFA)', 'K'],
        'bidang_keahlian' => ['Bidang keahlian', 'L'],
        'tanggung_jawab' => ['Tanggung jawab', 'M'],
        'mata_kuliah' => ['Mata kuliah', 'N'],
        'linkedin_url' => ['LinkedIn', 'O'],
        'google_scholar_url' => ['Google Scholar', 'P'],
    ];

    public static function rules(): array
    {
        $rules = [];
        foreach (self::FIELDS as $field => $info) {
            $rules[$field] = str_ends_with($field, '_url')
                ? ['nullable', 'string', 'max:2000', 'url:http,https']
                : ['nullable', 'string', 'max:5000', new SafeText];
        }
        return $rules;
    }

    public static function source(array $row): array
    {
        $data = [];
        foreach (self::FIELDS as $field => [$label, $column]) {
            $value = trim((string) ($row[$column] ?? ''));
            $data[$field] = $value === '' || $value === '-' ? null : $value;
        }
        return $data;
    }
}
