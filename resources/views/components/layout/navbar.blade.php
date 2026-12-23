@php
    $user = auth()->user();
    $isDosen = $user && $user->role === 'dosen' && $user->registration_status === \App\Models\User::STATUS_APPROVED;
    $isManager = $user && in_array($user->role, ['admin', 'content_creator', 'ketua'], true);
    $area = $isDosen ? 'dosen' : 'user';
    $dashboardUrl = match ($user?->role) {
        'admin' => url('/beranda-admin'),
        'ketua' => route('ketua.dashboard'),
        'content_creator' => url('/beranda-creator'),
        default => url('/'),
    };
    $menu = [
        ['label' => 'Beranda', 'url' => $isDosen ? url('/beranda-dosen') : url('/'), 'active' => $isDosen ? ['beranda-dosen'] : ['/']],
        ['label' => 'Tentang Kami', 'url' => url("/about-{$area}"), 'active' => ["about-{$area}"]],
        ['label' => 'Program', 'url' => url("/program-{$area}"), 'active' => ["program-{$area}"]],
        ['label' => 'Proyek', 'url' => url("/project-{$area}"), 'active' => ["project-{$area}"]],
        ['label' => 'Berita', 'url' => url("/news-{$area}"), 'active' => ["news-{$area}", 'news/*']],
        ['label' => 'Publikasi', 'url' => url('/publication-user'), 'active' => ['publication-user', 'publications/*']],
        ['label' => 'HKI', 'url' => route('hki.index'), 'active' => ['hki', 'hki/*']],
        ['label' => 'Aktivitas', 'url' => route('activities.index'), 'active' => ['aktivitas', 'aktivitas/*']],
        ['label' => 'Tim', 'url' => url("/team-{$area}"), 'active' => ["team-{$area}", 'biografi-*']],
        ['label' => 'Mitra', 'url' => url("/mitra-{$area}"), 'active' => ["mitra-{$area}"]],
    ];
    $socials = collect(config('smartcity.socials'))->filter(fn ($item) => ! empty($item['url']));
    $notifications = $isDosen ? $user->notifications()->limit(10)->get() : collect();
    $unreadCount = $isDosen ? $user->unreadNotifications()->count() : 0;
    $unreadLabel = $unreadCount > 9 ? '9+' : $unreadCount;
@endphp

<div class="sc-topbar">
    <div class="container">
        <div class="sc-topbar__info">
            <span class="d-none d-lg-inline-flex">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                {{ config('smartcity.address_short') }}
            </span>
            <a href="mailto:{{ config('smartcity.email') }}" class="d-none d-sm-inline-flex">
                <i class="bi bi-envelope-fill" aria-hidden="true"></i>
                {{ config('smartcity.email') }}
            </a>
            <a href="https://wa.me/{{ config('smartcity.whatsapp') }}" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                {{ config('smartcity.phone_display') }}
            </a>
        </div>
        <div class="sc-topbar__social">
            @foreach ($socials as $social)
                <a href="{{ $social['url'] }}" class="sc-social-btn" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}">
                    <i class="bi {{ $social['icon'] }}" aria-hidden="true"></i>
                </a>
            @endforeach
        </div>
    </div>
</div>

<nav class="navbar navbar-expand-xxl sc-navbar" id="scNavbar" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand" href="{{ $menu[0]['url'] }}">
            <img src="{{ asset('img/logosc.png') }}" alt="CoE Smart City Telkom University" width="160" height="60">
        </a>

        <div class="sc-navbar__mobile-actions d-xxl-none">
            @if ($isDosen)
                <button type="button" class="sc-icon-btn sc-theme-toggle" data-dosen-theme-toggle aria-label="Aktifkan mode gelap" aria-pressed="false">
                    <i class="bi bi-moon-stars sc-theme-icon--light" aria-hidden="true"></i>
                    <i class="bi bi-sun sc-theme-icon--dark" aria-hidden="true"></i>
                </button>
                <a href="{{ route('dosen.notifications.index') }}" class="sc-icon-btn" data-notif-mobile
                    aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    @if ($unreadCount > 0)
                        <span class="sc-badge-count" aria-hidden="true">{{ $unreadLabel }}</span>
                    @endif
                </a>
                <a href="{{ route('profil.dosen') }}" class="sc-icon-btn" aria-label="Profil saya">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                </a>
            @endif
            <button class="navbar-toggler sc-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Buka atau tutup menu">
                <span class="sc-toggler__bar"></span>
                <span class="sc-toggler__bar"></span>
                <span class="sc-toggler__bar"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav sc-navbar__menu">
                @foreach ($menu as $item)
                    @php $active = request()->is(...$item['active']); @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ $item['url'] }}" @if ($active) aria-current="page" @endif>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="sc-navbar__right">
                <form action="{{ route('search') }}" method="GET" class="sc-search" role="search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request()->routeIs('search') && is_string(request('q')) ? request('q') : '' }}"
                        placeholder="Cari konten..." aria-label="Cari konten" maxlength="100" minlength="2">
                </form>

                @if ($isDosen)
                    <button type="button" class="sc-icon-btn sc-theme-toggle d-none d-xxl-inline-flex" data-dosen-theme-toggle aria-label="Aktifkan mode gelap" aria-pressed="false">
                        <i class="bi bi-moon-stars sc-theme-icon--light" aria-hidden="true"></i>
                        <i class="bi bi-sun sc-theme-icon--dark" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown sc-user-dropdown d-none d-xxl-block">
                        <button type="button" class="sc-icon-btn" id="notifDropdown" data-bs-toggle="dropdown"
                            data-bs-auto-close="outside" aria-expanded="false"
                            aria-label="Notifikasi{{ $unreadCount > 0 ? ', '.$unreadCount.' belum dibaca' : '' }}">
                            <i class="bi bi-bell" aria-hidden="true"></i>
                            @if ($unreadCount > 0)
                                <span class="sc-badge-count" aria-hidden="true">{{ $unreadLabel }}</span>
                            @endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end sc-dropdown sc-notif" aria-labelledby="notifDropdown">
                            <div class="sc-notif__head">
                                <span class="sc-notif__head-title"><i class="bi bi-bell-fill" aria-hidden="true"></i> Notifikasi</span>
                                @if ($unreadCount > 0)
                                    <form action="{{ route('dosen.notifications.read-all') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="sc-notif__readall">Tandai semua dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="sc-notif__list">
                                @forelse ($notifications as $notif)
                                    <x-halaman-dosen.notifikasi-item :notif="$notif" />
                                @empty
                                    <div class="sc-notif__empty">
                                        <i class="bi bi-bell-slash" aria-hidden="true"></i>
                                        <p>Belum ada notifikasi baru.</p>
                                    </div>
                                @endforelse
                            </div>
                            <a href="{{ route('dosen.notifications.index') }}" class="sc-notif__foot">Lihat semua notifikasi</a>
                        </div>
                    </div>

                    <div class="dropdown sc-user-dropdown">
                        <button type="button" class="sc-avatar-btn dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                            @if ($user->foto)
                                <img src="{{ \App\Support\DatasetFile::url($user->foto) }}" alt="" class="sc-avatar">
                            @else
                                <span class="sc-avatar sc-avatar--initial">{{ mb_strtoupper(mb_substr($user->fullname, 0, 1)) }}</span>
                            @endif
                            <span class="sc-avatar-btn__name">{{ \Illuminate\Support\Str::words($user->fullname, 2, '') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end sc-dropdown sc-dropdown--account" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="{{ route('profil.dosen') }}"><i class="bi bi-person" aria-hidden="true"></i> Profil</a></li>
                            <li><a class="dropdown-item" href="{{ route('dosen.publikasi.index') }}"><i class="bi bi-journal-text" aria-hidden="true"></i> Publikasi Saya</a></li>
                            <li><a class="dropdown-item" href="{{ route('dosen.hki.index') }}"><i class="bi bi-award" aria-hidden="true"></i> HKI Saya</a></li>
                            <li><a class="dropdown-item" href="{{ route('dosen.aktivitas.index') }}"><i class="bi bi-clipboard-data" aria-hidden="true"></i> Aktivitas Saya</a></li>
                            @foreach (['program'=>'Program Saya', 'proyek'=>'Proyek Saya', 'mitra'=>'Mitra Saya'] as $catalog => $catalogLabel)
                                <li><a class="dropdown-item" href="{{ route('dosen.katalog.index', $catalog) }}">{{ $catalogLabel }}</a></li>
                            @endforeach
                            <li>
                                <a class="dropdown-item" href="{{ route('dosen.notifications.index') }}">
                                    <i class="bi bi-bell" aria-hidden="true"></i> Notifikasi
                                    @if ($unreadCount > 0)
                                        <span class="sc-notif__pill">{{ $unreadLabel }}</span>
                                    @endif
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST" id="logout-form" data-confirm="Apakah Anda yakin ingin keluar dari akun?">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @elseif ($isManager)
                    <a href="{{ route('contact') }}" class="sc-btn sc-btn--outline" aria-label="Kontak Kami">
                        <i class="bi bi-envelope" aria-hidden="true"></i> <span class="sc-btn__label">Kontak Kami</span>
                    </a>
                    <a href="{{ $dashboardUrl }}" class="sc-btn sc-btn--primary">
                        <i class="bi bi-speedometer2" aria-hidden="true"></i> Dashboard
                    </a>
                @else
                    <a href="{{ route('contact') }}" aria-label="Kontak Kami" class="sc-btn sc-btn--outline {{ request()->routeIs('contact') ? 'is-active' : '' }}">
                        <i class="bi bi-envelope" aria-hidden="true"></i> <span class="sc-btn__label">Kontak Kami</span>
                    </a>
                    <a href="{{ route('login') }}" class="sc-btn sc-btn--primary">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Login
                    </a>
                @endif
            </div>
        </div>
    </div>
</nav>
