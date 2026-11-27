<x-layout.admin :title="'Detail ' . $label" subtitle="Akses baca saja">
    <section class="card-admin"><div class="card-body">
        @if ($entity === 'hki')
            <x-hki-detail :hki="$record" />
        @elseif ($entity === 'aktivitas')
            <x-activity-detail :aktivitas="$record" />
        @else
            <dl class="row g-3">
                @foreach ($fields as $field => $name)
                    <dt class="col-12 col-md-3">{{ $name }}</dt>
                    <dd class="col-12 col-md-9 text-break" style="white-space: pre-wrap">@if ($record->$field && (str_ends_with($field, '_path') || in_array($field, ['foto', 'gallery_paths'], true)))@foreach ((array) $record->$field as $file)<a href="{{ \App\Support\DatasetFile::url($file) }}" target="_blank" rel="noopener">Lihat berkas</a>{{ !$loop->last ? ' · ' : '' }}@endforeach @else{{ \App\Support\KetuaData::display($field, $record->$field) }}@endif</dd>
                @endforeach
            </dl>
            @if ($entity === 'publikasi')<x-content-contributors :record="$record" />@endif
        @endif
        <a href="{{ route('ketua.data', $entity) }}" class="btn btn-light mt-3">Kembali ke daftar</a>
    </div></section>
</x-layout.admin>
