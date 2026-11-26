@props(['record'])
@php
    $payload = $record->dataset_payload;
    $labels = match ($payload['sheet'] ?? '') {
        'Dosen' => ['J' => 'Status keanggotaan', 'K' => 'JFA', 'L' => 'Bidang keahlian', 'M' => 'Tanggung jawab', 'N' => 'Mata kuliah', 'O' => 'LinkedIn', 'P' => 'Google Scholar'],
        'Tim' => ['M' => 'Email sumber', 'N' => 'Prodi / sekolah', 'O' => 'Fakultas', 'P' => 'Status sumber', 'Q' => 'Tanggung jawab'],
        'Publikasi' => ['R' => 'Dosen lain / catatan verifikasi'],
        'HKI' => ['O' => 'Dosen lain / catatan verifikasi'],
        'Aktivitas' => ['Q' => 'Dosen lain / catatan peserta'],
        default => [],
    };
@endphp
@if ($payload)
    <details class="border rounded p-3 mb-3">
        <summary>Data tambahan dari spreadsheet</summary>
        @foreach ($payload['rows'] ?? [] as $row)
            <dl class="mt-2 mb-0">
                @foreach ($labels as $key => $label)
                    @if (!empty($row[$key]))
                        <dt>{{ $label }}</dt>
                        <dd class="text-break" style="white-space: pre-wrap">{{ $row[$key] }}</dd>
                    @endif
                @endforeach
            </dl>
        @endforeach
    </details>
@endif
