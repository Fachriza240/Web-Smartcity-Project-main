<x-layout.admin title="Akun Ketua Smart City" subtitle="Informasi akun">
    <div class="card-admin"><div class="card-body"><dl><dt>Nama</dt><dd>{{ $user->fullname }}</dd><dt>Email</dt><dd class="text-break">{{ $user->email }}</dd><dt>Peran</dt><dd>Ketua Smart City</dd><dt>Hak akses</dt><dd>Melihat data, dashboard, dan hasil analisis.</dd></dl></div></div>
</x-layout.admin>
