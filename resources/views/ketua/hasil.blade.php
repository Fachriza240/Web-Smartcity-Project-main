<x-layout.admin title="Detail Penilaian Dosen" subtitle="Hasil AHP–SAW tersimpan">
    <h2 class="h4 text-break">{{ $hasil->user?->fullname }}</h2>
    <p>Skor: {{ number_format($hasil->skor_akhir, 2, ',', '.') }} · Peringkat: {{ $hasil->peringkat }} · {{ $hasil->kategori }}</p>
    <x-ketua-charts :charts="$charts" />
    <div class="card-admin"><div class="card-body"><div class="table-responsive"><table class="data-table"><thead><tr><th>Kode</th><th>Kriteria</th><th>Poin mentah</th><th>Skor normal</th><th>Bobot</th></tr></thead><tbody>
        @foreach ($baris as $row)<tr><td>{{ $row['kode'] }}</td><td>{{ $row['nama'] }}</td><td>{{ $row['mentah'] ?? $row['poin'] ?? '-' }}</td><td>{{ number_format($row['normal'], 2, ',', '.') }}</td><td>{{ number_format(($row['bobot'] ?? 0) * 100, 2, ',', '.') }}%</td></tr>@endforeach
    </tbody></table></div>
        <h3 class="fs-6 mt-4">Rekomendasi peran</h3><p class="text-break">{{ $hasil->rekomendasi_peran ?: '-' }}</p>
        <h3 class="fs-6">Pilar Smart City dan SDG</h3>
        <p>{{ collect($hasil->kompetensi['dimensi'] ?? [])->filter(fn ($info) => ($info['jumlah'] ?? 0) > 0)->map(fn ($info, $key) => config('dss.bidang_smart_city.' . $key . '.label', $key))->implode(', ') ?: '-' }}</p>
        <p>{{ collect($hasil->kompetensi['sdgs'] ?? [])->map(fn ($id) => 'SDG ' . $id)->implode(', ') ?: '-' }}</p>
        @if ($hasil->user)<a href="{{ route('ketua.detail', ['dosen', $hasil->user_id]) }}" class="btn btn-light">Lihat profil dosen</a>@endif
        <a href="{{ route('ketua.dss') }}" class="btn btn-light">Kembali</a>
    </div></div>
</x-layout.admin>
