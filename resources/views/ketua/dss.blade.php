<x-layout.admin title="Hasil AHP–SAW" subtitle="Hasil tersimpan · Akses baca saja">
    <p class="adm-muted">Perhitungan terakhir: {{ $terakhir?->format('d M Y H:i') ?? 'Belum ada perhitungan' }}{{ $terakhir ? ' WIB' : '' }}.</p>
    <x-ketua-charts :charts="$charts" />
    <section class="card-admin mb-4"><div class="card-body">
        <h2 class="card-title">Peringkat Dosen</h2>
        <div class="table-responsive"><table class="data-table"><thead><tr><th>Peringkat</th><th>Dosen</th><th>Program studi</th><th>Skor</th><th>Kategori</th><th>Detail</th></tr></thead><tbody>
            @forelse ($hasil as $item)
                <tr><td>{{ $item->peringkat }}</td><td class="text-break">{{ $item->user?->fullname }}</td><td class="text-break">{{ $item->user?->prodi }}</td><td>{{ number_format($item->skor_akhir, 2, ',', '.') }}</td><td>{{ $item->kategori }}</td><td><a class="btn btn-sm btn-light" href="{{ route('ketua.hasil', $item->user_id) }}">Lihat</a></td></tr>
            @empty<tr><td colspan="6">Belum ada hasil perhitungan.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-3">{{ $hasil->links() }}</div>
    </div></section>
    <section class="card-admin mb-4"><div class="card-body">
        <h2 class="card-title">Pembobotan AHP</h2>
        <div class="table-responsive"><table class="data-table"><thead><tr><th>Kode</th><th>Kriteria</th><th>Bobot</th></tr></thead><tbody>
            @forelse ($kriteria as $item)<tr><td>{{ $item->kode }}</td><td>{{ $item->nama }}</td><td>{{ number_format($item->bobot * 100, 2, ',', '.') }}%</td></tr>@empty<tr><td colspan="3">Belum ada bobot kriteria.</td></tr>@endforelse
        </tbody></table></div>
        @if ($ahp)
            <p class="mt-3">CR: {{ number_format($ahp->cr, 4, ',', '.') }} · {{ $ahp->konsisten ? 'Konsisten' : 'Tidak konsisten' }}</p>
            <h3 class="fs-6">Matriks perbandingan aktif</h3>
            @php
                $matrixCodes = $ahp->matriks['kriteria'] ?? $kriteria->pluck('kode')->all();
                $matrixValues = $ahp->matriks['nilai'] ?? $ahp->matriks ?? [];
            @endphp
            <div class="table-responsive"><table class="data-table" data-scroll-table><thead><tr><th>Kriteria</th>@foreach ($matrixCodes as $code)<th>{{ $code }}</th>@endforeach</tr></thead><tbody>
                @foreach ($matrixValues as $row)<tr><th>{{ $matrixCodes[$loop->index] ?? '-' }}</th>@foreach ($row as $value)<td>{{ is_numeric($value) ? number_format($value, 4, ',', '.') : '-' }}</td>@endforeach</tr>@endforeach
            </tbody></table></div>
            @if ($ahp->catatan)<p class="text-break mt-3">{{ $ahp->catatan }}</p>@endif
        @endif
    </div></section>
    <section class="card-admin"><div class="card-body">
        <h2 class="card-title">Dosen per Pilar Smart City dan SDG</h2>
        <div class="table-responsive"><table class="data-table"><thead><tr><th>Pilar</th><th>Dosen</th><th>Dokumen</th><th>Nama dosen</th><th>SDG terkait</th></tr></thead><tbody>
            @foreach ($peta as $row)<tr><td>{{ $row['label'] }}</td><td>{{ $row['jumlah_dosen'] }}</td><td>{{ $row['jumlah_dokumen'] }}</td><td class="text-break">@forelse ($row['dosen'] as $person)<a href="{{ route('ketua.hasil', $person['id']) }}">{{ $person['nama'] }}</a>{{ !$loop->last ? '; ' : '' }}@empty-@endforelse</td><td>{{ collect($row['sdgs'])->map(fn ($id) => 'SDG ' . $id)->implode(', ') ?: '-' }}</td></tr>@endforeach
        </tbody></table></div>
    </div></section>
</x-layout.admin>
