<x-halaman-dosen.konten-layout active="aktivitas" title="Detail Aktivitas">
    <div class="dsn-card dsn-card--padded"><x-activity-detail :aktivitas="$aktivitas" /></div>
    <a href="{{ route('dosen.aktivitas.index') }}" class="sc-btn sc-btn--ghost mt-3">Kembali</a>
</x-halaman-dosen.konten-layout>
