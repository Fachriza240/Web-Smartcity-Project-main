<x-halaman-dosen.konten-layout :active="$entity" :title="($record->exists ? 'Edit ' : 'Tambah ') . $label">
    <h2 class="dsn-toolbar__title mb-3">{{ $record->exists ? 'Edit' : 'Tambah' }} {{ $label }}</h2>
    <div class="dsn-note">Hanya {{ $titleField === 'judul' ? 'judul' : 'nama' }} yang wajib diisi. Lengkapi informasi lainnya jika tersedia. Data disimpan sebagai Draft dan memerlukan persetujuan admin, termasuk setelah Anda mengubah data yang sudah Publish.</div>
    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    @endif
    <form class="dsn-card p-3 p-md-4" method="POST" enctype="multipart/form-data" action="{{ $record->exists ? route('dosen.katalog.update', [$entity, $record->id]) : route('dosen.katalog.store', $entity) }}">
        @csrf
        @if ($record->exists) @method('PUT') @endif
        <div class="row g-3">
            @foreach ($fields as $name => $field)
                @php([$labelField, $type] = $field)
                <div class="{{ $type === 'textarea' || $name === $titleField ? 'col-12' : 'col-12 col-md-6' }}">
                    <label class="form-label" for="catalog-{{ $name }}">{{ $labelField }} @if ($name === $titleField)<span class="text-danger">*</span>@endif</label>
                    @if ($type === 'textarea')
                        <textarea class="form-control" id="catalog-{{ $name }}" name="{{ $name }}" rows="5" maxlength="5000">{{ old($name, $record->$name) }}</textarea>
                    @elseif ($type === 'select')
                        <select class="form-select" id="catalog-{{ $name }}" name="{{ $name }}">
                            <option value="">Pilih {{ strtolower($labelField) }}</option>
                            @foreach ($field[2] as $key => $option)<option value="{{ $key }}" @selected(old($name, $record->$name) === $key)>{{ $option }}</option>@endforeach
                        </select>
                    @else
                        <input class="form-control" id="catalog-{{ $name }}" name="{{ $name }}{{ $type === 'multiple' ? '[]' : '' }}" type="{{ $type === 'multiple' ? 'file' : $type }}" @if ($type === 'multiple') multiple accept="image/*" @elseif ($type === 'file' && $name !== 'dokumen') accept="image/*" @elseif ($type !== 'file') value="{{ old($name, $record->$name) }}" @endif @if ($name === $titleField) required minlength="3" maxlength="{{ $entity === 'proyek' ? 255 : 100 }}" @endif>
                        @if (in_array($type, ['file', 'multiple'], true))<div class="form-text">{{ $name === 'dokumen' ? 'Dokumen maksimal 20 MB.' : ($type === 'multiple' ? 'Maksimal 10 gambar, 4 MB per berkas.' : 'Gambar maksimal 4 MB per berkas.') }} Unggahan baru menggantikan berkas sebelumnya.</div>@endif
                    @endif
                    @error($name)<div class="text-danger">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
        @foreach ($uploads as $attribute => $upload)
            @foreach ((array) $record->$attribute as $file)
                @if ($file)<div class="mt-2 text-break"><a href="{{ \App\Support\DatasetFile::url($file) }}" target="_blank" rel="noopener">Lihat {{ $fields[$upload[0]][0] }} saat ini</a></div>@endif
            @endforeach
        @endforeach
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="sc-btn sc-btn--primary" type="submit">Simpan Draft / Ajukan ke Admin</button>
            <a class="sc-btn sc-btn--ghost" href="{{ route('dosen.katalog.index', $entity) }}">Batal</a>
        </div>
    </form>
</x-halaman-dosen.konten-layout>