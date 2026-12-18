<x-layout.admin :title="$label" subtitle="Daftar data · Akses baca saja">
    <section class="card-admin"><div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-12 col-md-6"><label for="ketuaSearch" class="visually-hidden">Cari judul atau nama</label><input id="ketuaSearch" type="search" class="form-control" name="q" maxlength="100" placeholder="Cari judul atau nama..." value="{{ $search }}"></div>
            @if (isset($fields['status']))
                <div class="col-12 col-md-3"><select class="form-select" name="status" aria-label="Filter status"><option value="">Semua status</option>@foreach (['Draft', 'Publish'] as $option)<option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>@endforeach</select></div>
            @endif
            <div class="col-12 col-md-auto"><button type="submit" class="btn btn-primary">Cari</button></div>
        </form>
        @php($columns = array_slice($fields, 0, 5, true))
        <div class="table-responsive"><table class="data-table"><thead><tr>@foreach ($columns as $field => $name)<th @class(['data-table__compact' => in_array($field, ['status', 'tahun'], true)])>{{ $name }}</th>@endforeach<th class="data-table__actions">Detail</th></tr></thead><tbody>
            @forelse ($records as $record)
                <tr>@foreach ($columns as $field => $name)<td @class(['data-table__primary' => $loop->first, 'data-table__compact' => in_array($field, ['status', 'tahun'], true), 'text-break' => ! in_array($field, ['status', 'tahun'], true)])>{{ \App\Support\KetuaData::display($field, $record->$field) }}</td>@endforeach<td class="data-table__actions"><a href="{{ route('ketua.detail', [$entity, $record->id]) }}" class="btn btn-sm btn-light">Lihat</a></td></tr>
            @empty<tr><td colspan="{{ count($columns) + 1 }}" class="text-center py-4">Belum ada data yang sesuai.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-3">{{ $records->links() }}</div>
    </div></section>
</x-layout.admin>
