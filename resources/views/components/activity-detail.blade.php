@props(['aktivitas', 'showTitle' => true, 'showDssNote' => true])
<article class="text-break">
    @if ($showTitle)<h2>{{ $aktivitas->judul }}</h2>@endif
    <dl class="row g-2">
        @foreach (['Dosen penginput / penanggung jawab' => $aktivitas->owner_name, 'Jenis' => $aktivitas->label_jenis, 'Tahun' => $aktivitas->tahun, 'Detail' => $aktivitas->ringkasan, 'Mitra' => $aktivitas->mitra, 'Pilar Smart City' => $aktivitas->label_bidang, 'SDG' => collect($aktivitas->sdgs ?? [])->map(fn ($id) => 'SDG ' . $id)->implode(', '), 'Keterangan' => $aktivitas->keterangan] as $label => $value)
            <dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8" style="white-space: pre-wrap">{{ $value ?: '-' }}</dd>
        @endforeach
    </dl>
    @if ($showDssNote && in_array($aktivitas->jenis, ['penelitian', 'abdimas', 'produk'], true))
        <p class="text-body-secondary">Peran pada detail berlaku bagi dosen utama. Dosen tambahan dihitung sebagai anggota dalam penilaian DSS.</p>
    @endif
    <x-content-contributors :record="$aktivitas" />
</article>
