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
                @foreach ([
                    'publikasi' => ['Publikasi', 'bi-journal-text', route('dosen.publikasi.index')],
                    'hki' => ['HKI', 'bi-award', route('dosen.hki.index')],
                    'aktivitas' => ['Aktivitas', 'bi-clipboard-data', route('dosen.aktivitas.index')],
                    'program' => ['Program', 'bi-calendar-event', route('dosen.katalog.index', 'program')],
                    'proyek' => ['Proyek', 'bi-kanban', route('dosen.katalog.index', 'proyek')],
                    'mitra' => ['Mitra', 'bi-people', route('dosen.katalog.index', 'mitra')],
                ] as $key => [$tabLabel, $tabIcon, $tabUrl])
                    <a href="{{ $tabUrl }}" class="dsn-tabs__item {{ $active === $key ? 'active' : '' }}" @if ($active === $key) aria-current="page" @endif>
                        <i class="bi {{ $tabIcon }}" aria-hidden="true"></i> {{ $tabLabel }}
                    </a>
                @endforeach
            </nav>

            {{ $slot }}
        </div>
    </main>
    <x-layout.footer />
</x-layout.link>