@props(['title' => 'Konten Saya', 'active' => ''])

<x-layout.link :title="$title">
    <x-layout.navbar />
    <main id="konten-utama" class="dsn-area">
        <div class="container">
            <header class="dsn-area__head">
                <div>
                    <h1 class="dsn-area__title">Konten Saya</h1>
                    <p class="dsn-area__lead">Kelola karya dan pengajuan konten website Anda.</p>
                </div>
                <a href="{{ route('profil.dosen') }}" class="sc-btn sc-btn--ghost sc-btn--sm">
                    <i class="bi bi-person-circle" aria-hidden="true"></i> Lihat Profil
                </a>
            </header>

            <nav class="dsn-tabs" aria-label="Jenis konten">
                @foreach (['program'=>'Program', 'proyek'=>'Proyek', 'mitra'=>'Mitra', 'tim'=>'Tim'] as $catalog => $catalogLabel)
                    <a href="{{ route('dosen.katalog.index', $catalog) }}" class="dsn-tabs__item {{ $active === $catalog ? 'active' : '' }}" @if ($active === $catalog) aria-current="page" @endif>{{ $catalogLabel }}</a>
                @endforeach
                <a href="{{ route('dosen.publikasi.index') }}" class="dsn-tabs__item {{ $active === 'publikasi' ? 'active' : '' }}" @if ($active === 'publikasi') aria-current="page" @endif>
                    <i class="bi bi-journal-text" aria-hidden="true"></i> Publikasi
                </a>
                <a href="{{ route('dosen.hki.index') }}" class="dsn-tabs__item {{ $active === 'hki' ? 'active' : '' }}" @if ($active === 'hki') aria-current="page" @endif>
                    <i class="bi bi-award" aria-hidden="true"></i> HKI
                </a>
                <a href="{{ route('dosen.aktivitas.index') }}" class="dsn-tabs__item {{ $active === 'aktivitas' ? 'active' : '' }}" @if ($active === 'aktivitas') aria-current="page" @endif>
                    <i class="bi bi-clipboard-data" aria-hidden="true"></i> Aktivitas
                </a>
            </nav>

            {{ $slot }}
        </div>
    </main>
    <x-layout.footer />
</x-layout.link>
