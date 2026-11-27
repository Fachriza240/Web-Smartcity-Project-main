<x-layout.admin title="Akun Dosen" subtitle="Kelola akun dan profil dosen Smart City">
    <div class="content-header"><div><h2 class="mb-1">Akun Dosen</h2><p class="mb-0">Akun dengan email kosong tetap tersimpan sebagai profil dan belum dapat login.</p></div><div class="header-actions"><a href="{{ route('admin.dosen-accounts.create') }}" class="btn btn-primary">Tambah Dosen</a></div></div>
    <section class="card-admin"><div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-12 col-md-6"><input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau NIP..." aria-label="Cari dosen" maxlength="100"></div>
            <div class="col-12 col-md-4"><select class="form-select" name="status" aria-label="Filter status"><option value="">Semua status</option>@foreach (['approved'=>'Disetujui', 'pending'=>'Menunggu persetujuan', 'rejected'=>'Ditolak', 'inactive'=>'Nonaktif'] as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-12 col-md-2"><button type="submit" class="btn btn-primary w-100">Cari</button></div>
        </form>
        <div class="table-responsive"><table class="data-table"><thead><tr><th>Nama</th><th>Email</th><th>NIP</th><th>Program studi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($dosens as $dosen)
                <tr><td class="text-break">{{ $dosen->fullname }}</td><td class="text-break">{{ $dosen->email ?: 'Belum diisi' }}</td><td>{{ $dosen->nip ?: '-' }}</td><td class="text-break">{{ $dosen->prodi ?: '-' }}</td><td>{{ ['approved'=>'Disetujui', 'pending'=>'Menunggu persetujuan', 'rejected'=>'Ditolak'][$dosen->registration_status] ?? $dosen->registration_status }}<br><span class="badge {{ $dosen->isActive() ? 'bg-success' : 'bg-secondary' }}">{{ $dosen->isActive() ? 'Aktif' : 'Nonaktif' }}</span></td><td><div class="action-buttons"><a class="btn btn-sm btn-light" href="{{ route('admin.dosen-accounts.show', $dosen) }}">Lihat</a><a class="btn btn-sm btn-primary" href="{{ route('admin.dosen-accounts.edit', $dosen) }}">Edit</a><form method="POST" action="{{ route('admin.dosen-accounts.destroy', $dosen) }}" data-confirm="Hapus akun {{ $dosen->fullname }}? Dosen tidak dapat login lagi. Publikasi, HKI, dan aktivitas tetap tersimpan.">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-danger">Hapus</button></form></div></td></tr>
            @empty<tr><td colspan="6" class="text-center py-4">Belum ada dosen yang sesuai.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-3">{{ $dosens->links() }}</div>
    </div></section>
</x-layout.admin>
