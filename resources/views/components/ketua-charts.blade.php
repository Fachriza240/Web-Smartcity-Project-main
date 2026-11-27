@props(['charts'])
<div class="row g-4 mb-4">
    @foreach ($charts as $chart)
        <div class="col-12 {{ count($charts) > 1 ? 'col-xl-6' : '' }}" style="min-width: 0">
            <section class="card-admin h-100">
                <div class="card-body">
                    <h2 class="card-title">{{ $chart['title'] }}</h2>
                    <div style="position: relative; height: {{ $chart['height'] ?? 340 }}px; min-width: 0">
                        <canvas id="{{ $chart['id'] }}" role="img" aria-label="{{ $chart['title'] }}"></canvas>
                    </div>
                    <details class="mt-3"><summary>Data grafik</summary>
                        <div class="table-responsive"><table class="data-table"><thead><tr><th>Keterangan</th><th>Nilai</th></tr></thead><tbody>
                            @forelse ($chart['labels'] as $index => $label)
                                <tr><td class="text-break">{{ $label }}</td><td>{{ $chart['values'][$index] }}</td></tr>
                            @empty<tr><td colspan="2">Belum ada data.</td></tr>@endforelse
                        </tbody></table></div>
                    </details>
                </div>
            </section>
        </div>
    @endforeach
</div>
<script id="ketuaChartData" type="application/json">@json($charts)</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/ketua-charts.js') }}"></script>
