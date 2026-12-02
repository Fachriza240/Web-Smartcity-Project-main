<x-halaman-dosen.konten-layout :active="$entity" :title="$label . ' Saya'">
    <div class="dsn-toolbar">
        <h2 class="dsn-toolbar__title">{{ $label }} Saya</h2>
        <a class="sc-btn sc-btn--primary" href="{{ route('dosen.katalog.create', $entity) }}">Tambah {{ $label }}</a>
    </div>
    <div class="dsn-note">Pengajuan disimpan sebagai Draft. Admin meninjau dan menyetujuinya sebelum tampil sebagai Publish. Perubahan oleh dosen pada data Publish akan kembali menjadi Draft.</div>
    <div class="dsn-card">
        @if ($records->isEmpty())
            <div class="dsn-empty"><p>Belum ada pengajuan {{ strtolower($label) }}.</p></div>
        @else
            <table class="dsn-table">
                <thead><tr><th>Judul / Nama</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr>
                            <td data-label="Judul / Nama" class="text-break">{{ $record->$titleField }}</td>
                            <td data-label="Status">{{ $record->status === 'Publish' ? 'Publish — disetujui admin' : 'Draft — menunggu persetujuan admin' }}</td>
                            <td data-label="Aksi">
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="sc-btn sc-btn--ghost sc-btn--sm" href="{{ route('dosen.katalog.edit', [$entity, $record->id]) }}">Edit</a>
                                    <form method="POST" action="{{ route('dosen.katalog.destroy', [$entity, $record->id]) }}" onsubmit="return confirm('Hapus data ini? Data yang sudah Publish juga akan dihapus dari website.');">
                                        @csrf @method('DELETE')
                                        <button class="sc-btn sc-btn--ghost sc-btn--sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-3">{{ $records->links() }}</div>
</x-halaman-dosen.konten-layout>
