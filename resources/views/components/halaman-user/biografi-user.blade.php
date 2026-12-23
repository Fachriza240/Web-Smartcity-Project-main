@props(['lecturer' => null, 'publications' => collect(), 'hkis' => collect()])

@if ($lecturer === null)
    <section class="sc-section"><div class="container sc-empty">
        <h1>Profil belum tersedia</h1>
        <p>Pilih dosen pada halaman tim untuk melihat biografinya.</p>
        <a href="{{ route('teams.frontend.index') }}">Kembali ke Tim</a>
    </div></section>
@else
@php
    $isDosenArea = auth()->check() && auth()->user()->role === 'dosen' && auth()->user()->registration_status === \App\Models\User::STATUS_APPROVED;
    $teamUrl = url($isDosenArea ? '/team-dosen' : '/team-user');

    $profile = [
        'nama' => $lecturer->fullname,
        'jabatan' => $lecturer->prodi ?: 'Dosen Peneliti',
        'unit' => trim(($lecturer->fakultas ? $lecturer->fakultas.', ' : '').'Telkom University'),
        'email' => $lecturer->email,
        'foto' => $lecturer->foto,
        'bio' => collect(preg_split('/\R+/', (string) $lecturer->bio))->map(fn ($p) => trim($p))->filter()->values()->all(),
        'bidang' => collect(preg_split('/[,;\n]+/', (string) $lecturer->bidang_penelitian))->map(fn ($p) => trim($p))->filter()->values()->all(),
    ];
@endphp

<section class="sc-bio-hero">
    <div class="container">
        <a href="{{ $teamUrl }}" class="sc-back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Tim</a>
        <div class="sc-bio-hero__grid">
            <div class="sc-bio-hero__photo">
                @php $photoUrl = \App\Support\DatasetFile::imageUrl($profile['foto']); @endphp
                <span data-photo-initial aria-hidden="true" @if ($photoUrl) hidden @endif>{{ mb_strtoupper(mb_substr($profile['nama'], 0, 1)) }}</span>
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" data-photo-fallback alt="Foto {{ $profile['nama'] }}">
                @endif
            </div>
            <div>
                <h1 class="sc-bio-hero__name">{{ $profile['nama'] }}</h1>
                <p class="sc-bio-hero__role">{{ $profile['jabatan'] }}</p>
                <p class="sc-bio-hero__unit"><i class="bi bi-building" aria-hidden="true"></i> {{ $profile['unit'] }}</p>
                @if ($profile['email'])
                    <a href="mailto:{{ $profile['email'] }}" class="sc-btn sc-btn--light sc-bio-hero__mail">
                        <i class="bi bi-envelope" aria-hidden="true"></i> {{ $profile['email'] }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="sc-section sc-bio">
    <div class="container">
        <div class="sc-bio__grid">
            <aside class="sc-bio__aside">
                <div class="sc-panel">
                    <h2 class="sc-panel__title">Bidang Penelitian</h2>
                    @if (! empty($profile['bidang']))
                        <ul class="sc-chips">
                            @foreach ($profile['bidang'] as $bidang)
                                <li>{{ $bidang }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="sc-panel__muted">Bidang penelitian belum diisi.</p>
                    @endif
                </div>
                    @php
                        $dimensiSmartCity = app(\App\Services\DssLaporanService::class)->dimensiPublik($lecturer);
                    @endphp
                    @if (count($dimensiSmartCity) > 0)
                        <div class="sc-panel">
                            <h2 class="sc-panel__title">Peta Kompetensi Smart City</h2>
                            <ul class="sc-chips">
                                @foreach ($dimensiSmartCity as $label)
                                    <li>{{ $label }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                <div class="sc-panel">
                    <h2 class="sc-panel__title">Ringkasan</h2>
                    <dl class="sc-bio__stats">
                        <div>
                            <dt>Publikasi</dt>
                            <dd>{{ $publications->count() }}</dd>
                        </div>
                        <div>
                            <dt>HKI</dt>
                            <dd>{{ $hkis->count() }}</dd>
                        </div>
                    </dl>
                </div>
            </aside>

            <div class="sc-bio__main">
                <x-dosen-profile-fields :user="$lecturer" />
                <div class="sc-panel">
                    <h2 class="sc-panel__title">Tentang</h2>
                    @forelse ($profile['bio'] as $paragraph)
                        <p class="sc-bio__text">{{ $paragraph }}</p>
                    @empty
                        <p class="sc-panel__muted">Biografi belum diisi.</p>
                    @endforelse
                </div>

                <div class="sc-panel">
                    <h2 class="sc-panel__title">Publikasi</h2>
                    @if ($publications->isNotEmpty())
                        <ul class="sc-list">
                            @foreach ($publications as $item)
                                <li class="sc-list__item">
                                    <span class="sc-list__year">{{ $item->tahun }}</span>
                                    <div>
                                        <h3 class="sc-list__title"><a href="{{ route('publications.show', $item) }}">{{ $item->judul }}</a></h3>
                                        <p class="sc-list__meta">{{ $item->kategori }}{{ $item->penerbit ? ', '.$item->penerbit : '' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="sc-panel__muted">Belum ada publikasi yang dipublikasikan.</p>
                    @endif
                </div>

                <div class="sc-panel">
                    <h2 class="sc-panel__title">Hak Kekayaan Intelektual</h2>
                    @if ($hkis->isNotEmpty())
                        <ul class="sc-list">
                            @foreach ($hkis as $item)
                                <li class="sc-list__item">
                                    <span class="sc-list__year">{{ $item->jenis_sertifikat }}</span>
                                    <div>
                                        <h3 class="sc-list__title"><a href="{{ route('hki.show', $item) }}">{{ $item->judul_sertifikat }}</a></h3>
                                        <p class="sc-list__meta">No. {{ $item->nomor_sertifikat }}{{ $item->tgl_terbit ? ', terbit '.$item->tgl_terbit->translatedFormat('d F Y') : '' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="sc-panel__muted">Belum ada HKI yang dipublikasikan.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@endif
