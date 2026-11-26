@props(['hki'])
<article class="text-break">
    <h2>{{ $hki->judul_sertifikat }}</h2>
    <dl class="row g-2">
        @foreach (['Nomor sertifikat' => $hki->nomor_sertifikat, 'Jenis' => $hki->jenis_sertifikat, 'Tanggal terbit' => $hki->tgl_terbit?->format('d M Y'), 'Pengusul' => $hki->recommender_name, 'Pencipta / pemegang hak' => $hki->pencipta] as $label => $value)
            <dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8">{{ $value ?: '-' }}</dd>
        @endforeach
        <dt class="col-sm-4">Anggota dosen Smart City</dt>
        <dd class="col-sm-8">{{ $hki->participantDosen()->pluck('fullname')->implode('; ') ?: '-' }}</dd>
        <dt class="col-sm-4">Dosen non-Smart City / mahasiswa</dt>
        <dd class="col-sm-8" style="white-space: pre-wrap">{{ $hki->external_contributors ?: '-' }}</dd>
        <dt class="col-sm-4">Pilar Smart City</dt>
        <dd class="col-sm-8">{{ collect($hki->smart_city_pillars ?? [])->map(fn ($key) => config('dss.bidang_smart_city.' . $key . '.label', $key))->implode(', ') ?: '-' }}</dd>
        <dt class="col-sm-4">SDG</dt>
        <dd class="col-sm-8">{{ collect($hki->sdgs ?? [])->map(fn ($id) => 'SDG ' . $id)->implode(', ') ?: '-' }}</dd>
    </dl>
    @if ($hki->file_sertifikat)
        <a class="btn btn-primary" href="{{ \App\Support\DatasetFile::url($hki->file_sertifikat) }}" target="_blank" rel="noopener">Lihat berkas sertifikat</a>
    @endif
</article>
