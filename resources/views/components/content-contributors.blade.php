@props(['record'])
<section class="my-3 text-break">
    <h3 class="fs-6">Dosen Smart City yang terlibat</h3>
    <p>{{ $record->participantDosen()->pluck('fullname')->implode('; ') ?: '-' }}</p>
    <h3 class="fs-6">Dosen non-Smart City / mahasiswa yang terlibat</h3>
    <p style="white-space: pre-wrap">{{ $record->external_contributors ?: '-' }}</p>
</section>
