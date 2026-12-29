@props(['charts'])
<div class="row g-4 mb-4 align-items-start">
    @foreach ($charts as $chart)
        <div class="col-12 {{ count($charts) > 1 ? 'col-xl-6' : '' }}" style="min-width: 0">
            <section class="card-admin">
                <div class="card-body">
                    <h2 class="card-title">{{ $chart['title'] }}</h2>
                    <div style="position: relative; height: {{ $chart['height'] ?? 340 }}px; min-width: 0">
                        <canvas id="{{ $chart['id'] }}" role="img" aria-label="{{ $chart['title'] }}"></canvas>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm mt-3" data-bs-toggle="modal"
                            data-bs-target="#chart-data-{{ $chart['id'] }}" aria-haspopup="dialog">
                        Data grafik
                    </button>
                </div>
            </section>
        </div>
    @endforeach
</div>
@foreach ($charts as $chart)
    <div class="modal fade" id="chart-data-{{ $chart['id'] }}" tabindex="-1"
         aria-labelledby="chart-data-title-{{ $chart['id'] }}" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5 text-break" id="chart-data-title-{{ $chart['id'] }}" tabindex="0">{{ $chart['title'] }}</h2>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup data grafik"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive"><table class="data-table"><thead><tr><th>Keterangan</th><th>Nilai</th></tr></thead><tbody>
                        @forelse ($chart['labels'] as $index => $label)
                            <tr><td class="text-break">{{ $label }}</td><td>{{ $chart['values'][$index] }}</td></tr>
                        @empty<tr><td colspan="2">Belum ada data.</td></tr>@endforelse
                    </tbody></table></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
<script id="ketuaChartData" type="application/json">@json($charts)</script>
<script src="{{ asset('vendor/chart.js/chart.umd.js') }}"></script>
<script src="{{ asset('js/ketua-charts.js') }}"></script>
