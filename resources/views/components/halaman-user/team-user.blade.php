@props(['lecturers' => collect(), 'staff' => collect(), 'interns' => collect()])

@php
    $isDosenArea = auth()->check() && auth()->user()->role === 'dosen' && auth()->user()->registration_status === \App\Models\User::STATUS_APPROVED;
    $bioRoute = $isDosenArea ? 'biografi.dosen' : 'biografi.user';

    $groups = [
        [
            'id' => 'tim-dosen',
            'label' => 'Dosen dan Peneliti',
            'icon' => 'bi-mortarboard',
            'members' => $lecturers->map(fn ($item) => [
                'nama' => $item->fullname,
                'jabatan' => $item->prodi ?: 'Dosen Peneliti',
                'bidang' => $item->bidang_penelitian ? \Illuminate\Support\Str::limit($item->bidang_penelitian, 60) : $item->fakultas,
                'foto' => $item->foto,
                'email' => $item->email,
                'url' => route($bioRoute, $item->id),
            ])->all(),
        ],
        [
            'id' => 'tim-staf',
            'label' => 'Staf',
            'icon' => 'bi-briefcase',
            'members' => $staff->map(fn ($item) => [
                'nama' => $item->nama,
                'jabatan' => $item->jabatan,
                'bidang' => $item->bidang,
                'foto' => $item->foto_path,
                'email' => $item->email,
                'linkedin' => $item->linkedin,
                'instagram' => $item->instagram,
                'github' => $item->github,
            ])->all(),
        ],
        [
            'id' => 'tim-magang',
            'label' => 'Magang',
            'icon' => 'bi-person-workspace',
            'members' => $interns->map(fn ($item) => [
                'nama' => $item->nama,
                'jabatan' => $item->jabatan,
                'bidang' => $item->bidang,
                'foto' => $item->foto_path,
                'email' => $item->email,
                'linkedin' => $item->linkedin,
                'instagram' => $item->instagram,
                'github' => $item->github,
            ])->all(),
        ],
    ];
@endphp

<section class="sc-page-hero">
    <div class="container">
        <span class="sc-page-hero__eyebrow"><span class="sc-page-hero__dot" aria-hidden="true"></span> Tim Kami</span>
        <h1 class="sc-page-hero__title">Orang-orang di balik<br><span class="text-blue">CoE Smart City</span></h1>
        <p class="sc-page-hero__lead">
            Dosen, peneliti, staf, dan mahasiswa magang yang bekerja bersama untuk mengubah gagasan kota cerdas
            menjadi solusi yang bisa dirasakan warga.
        </p>
    </div>
    <div class="sc-page-hero__wave" aria-hidden="true">
        <svg viewBox="0 0 1440 100" preserveAspectRatio="none">
            <path fill="#ffffff" d="M0,60 C360,110 720,10 1080,60 C1260,85 1380,50 1440,40 L1440,100 L0,100Z" />
        </svg>
    </div>
</section>

<section class="sc-section">
    <div class="container">
        <div class="sc-tabs" role="tablist" aria-label="Kelompok anggota tim" data-tab-group="tim">
            @foreach ($groups as $group)
                <button type="button" role="tab" class="sc-tab {{ $loop->first ? 'active' : '' }}" id="{{ $group['id'] }}-tab"
                    data-tab-target="{{ $group['id'] }}" aria-controls="{{ $group['id'] }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">
                    <i class="bi {{ $group['icon'] }}" aria-hidden="true"></i>
                    {{ $group['label'] }}
                    <span class="sc-tab__count">{{ count($group['members']) }}</span>
                </button>
            @endforeach
        </div>

        @foreach ($groups as $group)
            @php
                $members = $group['members'];
            @endphp
            <div class="sc-team-panel" id="{{ $group['id'] }}" role="tabpanel" aria-labelledby="{{ $group['id'] }}-tab"
                data-tab-panel="tim" @unless ($loop->first) hidden @endunless>
                @if (empty($members))
                    <div class="sc-empty mb-4">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <h3>Data belum tersedia</h3>
                        <p>Data {{ mb_strtolower($group['label']) }} akan ditampilkan di sini setelah ditambahkan.</p>
                    </div>
                @endif
                <div class="sc-team-grid">
                    @foreach ($members as $member)
                        @php
                            $url = $member['url'] ?? null;
                            $tag = $url ? 'a' : 'article';
                        @endphp
                        <{{ $tag }} class="sc-team-card" @if ($url) href="{{ $url }}" @endif>
                            <div class="sc-team-card__photo">
                                @php $photoUrl = \App\Support\DatasetFile::imageUrl($member['foto'] ?? null); @endphp
                                <span class="sc-team-card__initial" data-photo-initial aria-hidden="true" @if ($photoUrl) hidden @endif>{{ mb_strtoupper(mb_substr($member['nama'], 0, 1)) }}</span>
                                @if ($photoUrl)
                                    <img src="{{ $photoUrl }}" data-photo-fallback alt="Foto {{ $member['nama'] }}" loading="lazy">
                                @endif
                            </div>
                            <div class="sc-team-card__body">
                                <h2 class="sc-team-card__name">{{ $member['nama'] }}</h2>
                                <p class="sc-team-card__role">{{ $member['jabatan'] ?: '-' }}</p>
                                @if (! empty($member['bidang']))
                                    <p class="sc-team-card__field"><i class="bi bi-bookmark" aria-hidden="true"></i> {{ $member['bidang'] }}</p>
                                @endif
                                @if ($url)
                                    <span class="sc-team-card__more">Lihat biografi <i class="bi bi-arrow-right-short" aria-hidden="true"></i></span>
                                @elseif (! empty($member['email']) || ! empty($member['linkedin']) || ! empty($member['instagram']) || ! empty($member['github']))
                                    <div class="sc-team-card__links">
                                        @if (! empty($member['email']))
                                            <a href="mailto:{{ $member['email'] }}" aria-label="Email {{ $member['nama'] }}"><i class="bi bi-envelope" aria-hidden="true"></i></a>
                                        @endif
                                        @if (! empty($member['linkedin']))
                                            <a href="{{ $member['linkedin'] }}" target="_blank" rel="noopener" aria-label="LinkedIn {{ $member['nama'] }}"><i class="bi bi-linkedin" aria-hidden="true"></i></a>
                                        @endif
                                        @if (! empty($member['instagram']))
                                            <a href="https://instagram.com/{{ ltrim($member['instagram'], '@') }}" target="_blank" rel="noopener" aria-label="Instagram {{ $member['nama'] }}"><i class="bi bi-instagram" aria-hidden="true"></i></a>
                                        @endif
                                        @if (! empty($member['github']))
                                            <a href="https://github.com/{{ $member['github'] }}" target="_blank" rel="noopener" aria-label="GitHub {{ $member['nama'] }}"><i class="bi bi-github" aria-hidden="true"></i></a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </{{ $tag }}>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>
