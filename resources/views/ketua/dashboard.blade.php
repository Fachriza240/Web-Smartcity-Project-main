<x-layout.admin title="Dashboard Ketua Smart City" subtitle="Ringkasan seluruh data dan hasil penilaian">
    <p class="adm-muted">Akses baca saja. Jumlah konten mencakup data Draft dan Publish.</p>
    <div class="ketua-stats"><x-admin.stats :items="$stats" /></div>
    <p class="adm-muted my-3">Perhitungan DSS terakhir: {{ $terakhir?->format('d M Y H:i') ?? 'Belum ada perhitungan' }}{{ $terakhir ? ' WIB' : '' }}. Grafik pilar, SDG, dan peringkat menggunakan hasil perhitungan yang tersimpan.</p>
    <x-ketua-charts :charts="$charts" />
</x-layout.admin>
