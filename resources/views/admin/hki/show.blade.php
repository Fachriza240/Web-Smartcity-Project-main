<x-layout.admin title="Detail HKI">
    <div class="card-admin p-3 p-md-4"><x-hki-detail :hki="$hki" /></div>
    <a href="{{ route('admin.hki.edit', $hki) }}" class="btn btn-primary mt-3">Edit HKI</a>
    <a href="{{ route('admin.hki.index') }}" class="btn btn-light mt-3">Kembali</a>
</x-layout.admin>
