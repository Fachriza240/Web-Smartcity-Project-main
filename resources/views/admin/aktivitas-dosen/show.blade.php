<x-layout.admin title="Detail Aktivitas Dosen">
    <div class="card-admin p-3 p-md-4"><x-activity-detail :aktivitas="$aktivitas" /></div>
    <a href="{{ route('admin.aktivitas-dosen.edit', $aktivitas) }}" class="btn btn-primary mt-3">Edit</a>
    <a href="{{ route('admin.aktivitas-dosen.index') }}" class="btn btn-light mt-3">Kembali</a>
</x-layout.admin>
