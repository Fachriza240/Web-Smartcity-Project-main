<x-layout.link :title="$hki->judul_sertifikat">
    <x-layout.navbar />
    <main id="konten-utama" class="activity-public">
        <div class="container">
            <nav class="activity-public__breadcrumb" aria-label="Breadcrumb"><a href="{{ route('hki.index') }}">HKI</a><span aria-hidden="true">/</span><span aria-current="page">Detail HKI</span></nav>
            <section class="activity-public__article">
                <h1 class="h3 mb-4">Detail Hak Kekayaan Intelektual</h1>
                <x-hki-detail :hki="$hki" />
                <a class="sc-btn sc-btn--outline mt-3" href="{{ route('hki.index') }}">Kembali ke Daftar HKI</a>
            </section>
        </div>
    </main>
    <x-layout.footer />
</x-layout.link>
