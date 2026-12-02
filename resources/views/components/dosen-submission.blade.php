@props(['record'])
@if ($record->requires_admin_approval)
    <div class="alert alert-info text-break" role="note">
        Pengajuan dosen: <strong>{{ $record->submitter?->fullname ?? 'Akun dosen telah dihapus' }}</strong>.
        @if (auth()->user()?->role === 'admin')
            Untuk menyetujui, periksa isian, pilih status <strong>Publish</strong>, lalu klik <strong>Simpan</strong>.
        @else
            Hanya admin yang dapat menyetujui pengajuan ini. Perubahan akan disimpan kembali sebagai Draft.
        @endif
    </div>
@endif
