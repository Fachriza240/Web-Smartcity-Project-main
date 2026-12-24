<x-layout.link title="Aktivitas Dosen">
    <x-layout.navbar />
    <main id="konten-utama" class="activity-public">
        <div class="container">
            <header class="activity-public__heading">
                <span class="activity-public__eyebrow">CoE Smart City</span>
                <h1>Aktivitas Dosen</h1>
                <p>Jelajahi kegiatan penelitian, pengabdian, inovasi, dan kolaborasi dosen Smart City.</p>
            </header>
            <form method="GET" action="{{ route('activities.index') }}" class="activity-public__filters" role="search">
                <div><label for="activity-search">Cari aktivitas</label><input id="activity-search" class="form-control" type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Judul, dosen utama, atau mitra"></div>
                <div><label for="activity-kind">Jenis kegiatan</label><select id="activity-kind" name="jenis" class="form-select"><option value="">Semua jenis</option>@foreach (\App\Models\AktivitasDosen::jenisList() as $key => $label)<option value="{{ $key }}" @selected($jenis === $key)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="activity-year">Tahun</label><select id="activity-year" name="tahun" class="form-select"><option value="">Semua tahun</option>@foreach ($years as $year)<option value="{{ $year }}" @selected($tahun === (int) $year)>{{ $year }}</option>@endforeach</select></div>
                <div class="activity-public__filter-actions"><button class="sc-btn sc-btn--primary" type="submit">Terapkan</button>@if ($search !== '' || $jenis !== '' || $tahun !== null)<a class="sc-btn sc-btn--outline" href="{{ route('activities.index') }}">Reset</a>@endif</div>
            </form>
            <p class="activity-public__count" aria-live="polite">{{ $activities->total() }} aktivitas ditemukan</p>
            @if ($activities->isEmpty())
                <div class="activity-public__empty"><h2>Belum ada aktivitas yang ditampilkan</h2><p>Coba ubah pencarian atau filter kegiatan.</p></div>
            @else
                <div class="activity-public__grid">
                    @foreach ($activities as $activity)
                        <article class="activity-public__card">
                            <div class="activity-public__meta"><span>{{ $activity->label_jenis ?: 'Aktivitas' }}</span>@if ($activity->tahun !== null)<span>{{ $activity->tahun }}</span>@endif</div>
                            <h2><a href="{{ route('activities.show', $activity) }}">{{ $activity->judul }}</a></h2>
                            <p class="activity-public__owner activity-public__contributors">
                                <strong>Dosen Smart City yang terlibat</strong>
                                {{ $activity->participantNames($dosens)->implode('; ') ?: $activity->owner_name }}
                            </p>
                            <p class="activity-public__owner activity-public__contributors">
                                <strong>Dosen non-Smart City / mahasiswa yang terlibat</strong>
                                <span class="activity-public__external">{{ $activity->external_contributors ?: '-' }}</span>
                            </p>
                            @if ($activity->mitra)<p><strong>Mitra:</strong> {{ \Illuminate\Support\Str::limit($activity->mitra, 160) }}</p>@endif
                            @if ($activity->label_bidang !== '-')<p class="activity-public__pillars">{{ $activity->label_bidang }}</p>@endif
                            @if ($activity->sdgs)<p class="activity-public__sdgs">{{ collect($activity->sdgs)->map(fn ($id) => 'SDG ' . $id)->implode(' · ') }}</p>@endif
                            <a class="activity-public__detail" href="{{ route('activities.show', $activity) }}">Lihat detail <i class="bi bi-arrow-right" aria-hidden="true"></i><span class="visually-hidden"> {{ $activity->judul }}</span></a>
                        </article>
                    @endforeach
                </div>
            @endif
            <nav class="activity-public__pagination" aria-label="Halaman aktivitas">{{ $activities->links() }}</nav>
        </div>
    </main>
    <x-layout.footer />
</x-layout.link>
