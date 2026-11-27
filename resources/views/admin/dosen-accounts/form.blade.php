<x-layout.admin :title="$creating ? 'Tambah Akun Dosen' : 'Edit Akun Dosen'">
    <div class="card-admin"><div class="card-body">
        <p class="adm-muted">Nama wajib diisi. Email dan password diperlukan agar dosen dapat login. Data profil lainnya dapat dilengkapi kemudian.</p>
        <form method="POST" action="{{ $creating ? route('admin.dosen-accounts.store') : route('admin.dosen-accounts.update', $dosen) }}" enctype="multipart/form-data" data-validate novalidate>
            @csrf @unless ($creating) @method('PUT') @endunless
            <div class="row g-3">
                @foreach (['fullname'=>'Nama lengkap', 'email'=>'Email', 'nip'=>'NIP', 'prodi'=>'Program studi', 'fakultas'=>'Fakultas', 'bidang_penelitian'=>'Bidang penelitian'] as $field=>$label)
                    <div class="col-12 col-md-6" data-field>
                        <label for="{{ $field }}" class="form-label">{{ $label }}@if ($field === 'fullname') <span class="text-danger">*</span>@endif</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $dosen->$field) }}" @required($field === 'fullname') data-label="{{ $label }}" data-rules="{{ $field === 'fullname' ? 'required|min:3|max:100|name' : ($field === 'email' ? 'email|min:6|max:254' : '') }}">
                        @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                @endforeach
                <div class="col-12 col-md-6" data-field><label for="password" class="form-label">{{ $creating ? 'Password awal' : 'Password baru (opsional)' }}</label><input id="password" type="password" name="password" autocomplete="new-password" class="form-control" data-label="Password" data-rules="min:8|max:64"><div class="form-text">8–64 karakter. Wajib saat membuat akun beremail atau menambahkan email pertama kali. Pada akun yang sudah beremail, kosongkan untuk mempertahankan password.</div>@error('password')<div class="text-danger">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6" data-field><label for="password_confirmation" class="form-label">Konfirmasi password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control" data-label="Konfirmasi password" data-rules="same:password"></div>
                <div class="col-12" data-field><label for="bio" class="form-label">Biografi</label><textarea id="bio" name="bio" class="form-control" rows="4" maxlength="2000">{{ old('bio', $dosen->bio) }}</textarea>@error('bio')<div class="text-danger">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6" data-field><label for="foto" class="form-label">Foto</label><input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control"><div class="form-text">JPG, PNG, atau WEBP, maksimal 4 MB. Foto lama tetap tersimpan jika tidak diganti.</div>@error('foto')<div class="text-danger">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-6"><input type="hidden" name="is_active" value="0"><label class="form-check mt-4"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $dosen->isActive()))><span class="form-check-label">Akun aktif</span></label>@error('is_active')<div class="text-danger">{{ $message }}</div>@enderror</div>
            </div>
            <x-dosen-profile-fields :user="$dosen" :editable="true" />
            <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-success" data-confirm-submit="Simpan data akun dosen ini?">Simpan</button><a href="{{ route('admin.dosen-accounts.index') }}" class="btn btn-light">Batal</a></div>
        </form>
    </div></div>
</x-layout.admin>
