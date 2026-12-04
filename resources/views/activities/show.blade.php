<x-layout.link :title="$aktivitas->judul">
    <x-layout.navbar />
    <main id="konten-utama" class="activity-public">
        <div class="container">
            <nav class="activity-public__breadcrumb" aria-label="Breadcrumb"><a href="{{ route('activities.index') }}">Aktivitas Dosen</a><span aria-hidden="true">/</span><span aria-current="page">Detail aktivitas</span></nav>
            <section class="activity-public__article">
                <header class="activity-public__heading"><span class="activity-public__eyebrow">{{ $aktivitas->label_jenis ?: 'Aktivitas Dosen' }}</span><h1>{{ $aktivitas->judul }}</h1></header>
                <x-activity-detail :aktivitas="$aktivitas" :show-title="false" :show-dss-note="false" />
                <a class="sc-btn sc-btn--outline mt-3" href="{{ route('activities.index') }}">Kembali ke Aktivitas</a>
            </section>
        </div>
    </main>
    <x-layout.footer />
</x-layout.link>
