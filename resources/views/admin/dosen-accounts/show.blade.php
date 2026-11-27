<x-layout.admin title="Detail Akun Dosen">
    <div class="card-admin"><div class="card-body">
        <h2 class="h4 text-break">{{ $dosen->fullname }}</h2>
        <dl class="row g-3">
            @foreach (['email'=>'Email', 'nip'=>'NIP', 'prodi'=>'Program studi', 'fakultas'=>'Fakultas', 'registration_status'=>'Status persetujuan', 'last_login_at'=>'Login terakhir', 'bio'=>'Biografi', 'bidang_penelitian'=>'Bidang penelitian'] as $field=>$label)<dt class="col-12 col-md-3">{{ $label }}</dt><dd class="col-12 col-md-9 text-break" style="white-space: pre-wrap">{{ \App\Support\KetuaData::display($field, $dosen->$field) }}</dd>@endforeach
            <dt class="col-12 col-md-3">Akun aktif</dt><dd class="col-12 col-md-9">{{ $dosen->isActive() ? 'Ya' : 'Tidak' }}</dd>
        </dl>
        @if ($dosen->foto)<a href="{{ \App\Support\DatasetFile::url($dosen->foto) }}" target="_blank" rel="noopener">Lihat foto</a>@endif
        <x-dosen-profile-fields :user="$dosen" />
        <div class="d-flex flex-wrap gap-2"><a href="{{ route('admin.dosen-accounts.edit', $dosen) }}" class="btn btn-primary">Edit Akun</a><a href="{{ route('admin.dosen-accounts.index') }}" class="btn btn-light">Kembali</a></div>
    </div></div>
</x-layout.admin>
