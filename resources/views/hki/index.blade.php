<x-layout.link title="Hak Kekayaan Intelektual">
    <x-layout.navbar />
    <main id="konten-utama" class="activity-public hki-public">
        <div class="container">
            <header class="activity-public__heading">
                <span class="activity-public__eyebrow">Karya dan Inovasi Smart City</span>
                <h1>Hak Kekayaan Intelektual</h1>
                <p>Jelajahi hak cipta, paten, dan karya intelektual yang telah dipublikasikan oleh CoE Smart City.</p>
            </header>
            <form method="GET" action="{{ route('hki.index') }}" class="activity-public__filters activity-public__filters--hki" role="search">
                <div>
                    <label for="hki-search">Cari HKI</label>
                    <input id="hki-search" class="form-control" type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Judul, pencipta, atau nomor sertifikat">
                </div>
                <div>
                    <label for="hki-kind">Jenis HKI</label>
                    <select id="hki-kind" name="jenis" class="form-select">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\Hki::JENIS as $kind)
                            <option value="{{ $kind }}" @selected($jenis === $kind)>{{ $kind }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="activity-public__filter-actions">
                    <button class="sc-btn sc-btn--primary" type="submit">Terapkan</button>
                    @if ($search !== '' || $jenis !== '')
                        <a class="sc-btn sc-btn--outline" href="{{ route('hki.index') }}">Reset</a>
                    @endif
                </div>
            </form>
            <p class="activity-public__count" aria-live="polite">{{ $hkis->total() }} HKI ditemukan</p>
            @if ($hkis->isEmpty())
                <div class="activity-public__empty">
                    <h2>Belum ada HKI yang ditampilkan</h2>
                    <p>Coba ubah kata kunci atau jenis HKI yang dipilih.</p>
                </div>
            @else
                <div class="activity-public__grid">
                    @foreach ($hkis as $hki)
                        <article class="activity-public__card">
                            <div class="activity-public__meta">
                                <span><i class="bi bi-award" aria-hidden="true"></i> {{ $hki->jenis_sertifikat ?: 'HKI' }}</span>
                                @if ($hki->tgl_terbit)
                                    <time datetime="{{ $hki->tgl_terbit->toDateString() }}">{{ $hki->tgl_terbit->format('d M Y') }}</time>
                                @endif
                            </div>
                            <h2><a href="{{ route('hki.show', $hki) }}">{{ $hki->judul_sertifikat }}</a></h2>
                            <p class="activity-public__owner"><strong>Pencipta:</strong> {{ $hki->pencipta ?: $hki->recommender_name }}</p>
                            @if ($hki->nomor_sertifikat)
                                <p><strong>Nomor sertifikat:</strong> {{ $hki->nomor_sertifikat }}</p>
                            @endif
                            <a class="activity-public__detail" href="{{ route('hki.show', $hki) }}">Lihat detail <i class="bi bi-arrow-right" aria-hidden="true"></i><span class="visually-hidden"> {{ $hki->judul_sertifikat }}</span></a>
                        </article>
                    @endforeach
                </div>
            @endif
            <div class="activity-public__pagination">{{ $hkis->links() }}</div>
        </div>
    </main>
    <x-layout.footer />
</x-layout.link>
