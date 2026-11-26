<x-layout.link :title="$hki->judul_sertifikat">
    <x-layout.navbar />
    <main id="konten-utama" class="sc-section">
        <div class="container"><div class="sc-panel"><x-hki-detail :hki="$hki" /></div></div>
    </main>
    <x-layout.footer />
</x-layout.link>
