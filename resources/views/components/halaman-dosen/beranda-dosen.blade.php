@php
    $user = auth()->user();
    $unreadCount = $user->unreadNotifications()->count();
    $statusLabel = match ($user->registration_status) {
        \App\Models\User::STATUS_APPROVED => 'Disetujui',
        \App\Models\User::STATUS_REJECTED => 'Ditolak',
        default => 'Menunggu Validasi',
    };
    $contents = [
        [
            'label' => 'Publikasi',
            'icon' => 'bi-journal-text',
            'text' => 'Jurnal, prosiding, buku, dan laporan',
            'count' => \App\Models\Publication::forDosen($user)->count(),
            'waiting' => 0,
            'index' => route('dosen.publikasi.index'),
            'create' => route('dosen.publikasi.create'),
        ],
        [
            'label' => 'HKI',
            'icon' => 'bi-award',
            'text' => 'Hak cipta, paten, merek, dan lainnya',
            'count' => \App\Models\Hki::forDosen($user)->count(),
            'waiting' => 0,
            'index' => route('dosen.hki.index'),
            'create' => route('dosen.hki.create'),
        ],
        [
            'label' => 'Aktivitas',
            'icon' => 'bi-clipboard-data',
            'text' => 'Penelitian, abdimas, dan kolaborasi',
            'count' => \App\Models\AktivitasDosen::milik($user)->count(),
            'waiting' => 0,
            'index' => route('dosen.aktivitas.index'),
            'create' => route('dosen.aktivitas.create'),
        ],
    ];
    foreach ([
        'program' => [\App\Models\Program::class, 'Program', 'bi-calendar-event', 'Program kegiatan CoE Smart City'],
        'proyek' => [\App\Models\Project::class, 'Proyek', 'bi-kanban', 'Proyek yang Anda kerjakan'],
        'mitra' => [\App\Models\Partner::class, 'Mitra', 'bi-people', 'Instansi yang bekerja sama'],
    ] as $entity => [$model, $label, $icon, $text]) {
        $contents[] = [
            'label' => $label,
            'icon' => $icon,
            'text' => $text,
            'count' => $model::where('submitted_by', $user->id)->count(),
            'waiting' => $model::where('submitted_by', $user->id)->where('status', 'Draft')->count(),
            'index' => route('dosen.katalog.index', $entity),
            'create' => route('dosen.katalog.create', $entity),
        ];
    }
    $isEmpty = collect($contents)->sum('count') === 0;
@endphp

<section class="dsn-quick" aria-labelledby="dsn-quick-title">
    <div class="container">
        <div class="dsn-quick__head">
            <h2 id="dsn-quick-title">Selamat datang, {{ $user->fullname }}</h2>
            <p>Kelola semua karya dan pengajuan konten Anda dari satu tempat.</p>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="{{ route('profil.dosen') }}" class="sc-btn sc-btn--ghost sc-btn--sm">
                <i class="bi bi-person-circle" aria-hidden="true"></i> Profil Saya
            </a>
            <a href="{{ route('dosen.status') }}" class="sc-btn sc-btn--ghost sc-btn--sm">
                <i class="bi bi-patch-check" aria-hidden="true"></i> Status Registrasi: {{ $statusLabel }}
            </a>
            <a href="{{ route('dosen.notifications.index') }}" class="sc-btn sc-btn--ghost sc-btn--sm">
                <i class="bi bi-bell" aria-hidden="true"></i> {{ $unreadCount > 0 ? $unreadCount.' notifikasi belum dibaca' : 'Tidak ada notifikasi baru' }}
            </a>
        </div>

        @if ($isEmpty)
            <p class="dsn-hub__empty" role="status">Belum ada data publikasi dan HKI maupun konten lain. Pilih Tambah pada salah satu kartu untuk mulai mengisi.</p>
        @endif

        <div class="dsn-hub">
            @foreach ($contents as $content)
                <article class="dsn-hub__card">
                    <div class="dsn-hub__top">
                        <span class="dsn-hub__icon"><i class="bi {{ $content['icon'] }}" aria-hidden="true"></i></span>
                        <div>
                            <h3 class="dsn-hub__title">{{ $content['label'] }}</h3>
                            <p class="dsn-hub__text">{{ $content['text'] }}</p>
                        </div>
                    </div>
                    <p class="dsn-hub__count">
                        {{ $content['count'] > 0 ? $content['count'].' entri' : 'Belum ada data' }}
                        @if ($content['waiting'] > 0)
                            <span class="dsn-hub__waiting">{{ $content['waiting'] }} menunggu persetujuan</span>
                        @endif
                    </p>
                    <div class="dsn-hub__actions">
                        <a href="{{ $content['index'] }}" class="sc-btn sc-btn--ghost sc-btn--sm" aria-label="Kelola {{ $content['label'] }}">Kelola</a>
                        <a href="{{ $content['create'] }}" class="sc-btn sc-btn--primary sc-btn--sm" aria-label="Tambah {{ $content['label'] }}">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>