<?php

namespace App\Http\Controllers;

use App\Models\AktivitasDosen;
use App\Models\DssAhp;
use App\Models\DssHasil;
use App\Models\DssKriteria;
use App\Models\Publication;
use App\Models\TrustedDevice;
use App\Services\DssLaporanService;
use App\Support\KetuaData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KetuaController extends Controller
{
    public function dashboard(DssLaporanService $laporan)
    {
        $stats = [];
        foreach (KetuaData::definitions() as $entity => [$model, $label]) {
            $stats[] = ['label'=>$label, 'value'=>KetuaData::query($entity)->count(), 'icon'=>'bi-bar-chart', 'color'=>'icon-bg-blue', 'url'=>route('ketua.data', $entity), 'action'=>'Lihat data'];
        }
        $semua = DssHasil::with('user:id,fullname')->get();
        $peta = $laporan->petaDimensi($semua);
        $sdgs = array_fill_keys(array_keys(config('sdg')), 0);
        foreach ($semua->unique('user_id') as $hasil) {
            foreach (array_unique($hasil->kompetensi['sdgs'] ?? []) as $sdg) {
                if (isset($sdgs[$sdg])) { $sdgs[$sdg]++; }
            }
        }
        $years = Publication::selectRaw('tahun, COUNT(*) as jumlah')->groupBy('tahun')->orderBy('tahun')->get();
        $activities = AktivitasDosen::selectRaw('jenis, COUNT(*) as jumlah')->groupBy('jenis')->get();
        $top = $semua->sortBy('peringkat')->take(10);
        $charts = [
            ['id'=>'ketuaKonten', 'title'=>'Jumlah seluruh data', 'labels'=>array_column($stats, 'label'), 'values'=>array_column($stats, 'value')],
            ['id'=>'ketuaPublikasi', 'title'=>'Publikasi per tahun', 'labels'=>$years->map(fn ($r) => $r->tahun ?? 'Belum diisi')->all(), 'values'=>$years->pluck('jumlah')->all()],
            ['id'=>'ketuaAktivitas', 'title'=>'Aktivitas per jenis', 'labels'=>$activities->map(fn ($r) => AktivitasDosen::jenisList()[$r->jenis] ?? 'Belum diisi')->all(), 'values'=>$activities->pluck('jumlah')->all()],
            ['id'=>'ketuaPeringkat', 'title'=>'Sepuluh skor dosen tertinggi', 'labels'=>$top->map(fn ($r) => $r->user?->fullname ?? '-')->values()->all(), 'values'=>$top->pluck('skor_akhir')->values()->all(), 'score'=>true],
            ['id'=>'ketuaPilar', 'title'=>'Jumlah dosen per pilar Smart City', 'labels'=>array_column($peta, 'label'), 'values'=>array_column($peta, 'jumlah_dosen')],
            ['id'=>'ketuaSdg', 'title'=>'Jumlah dosen per SDG', 'labels'=>array_map(fn ($id) => 'SDG ' . $id . ' · ' . config('sdg.' . $id), array_keys($sdgs)), 'values'=>array_values($sdgs), 'height'=>510],
        ];
        return view('ketua.dashboard', compact('stats', 'charts') + ['terakhir'=>$laporan->terakhirDihitung()]);
    }

    public function index(Request $request, string $entity)
    {
        [$model, $label, $titleField, $fields] = KetuaData::definition($entity);
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $status = in_array($request->query('status'), ['Draft', 'Publish'], true) ? $request->query('status') : '';
        $records = KetuaData::query($entity)
            ->when($search !== '', fn ($q) => $q->where($titleField, 'like', '%' . $search . '%'))
            ->when($status !== '' && isset($fields['status']), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')->paginate(15)->withQueryString();
        return view('ketua.data', compact('entity', 'label', 'fields', 'records', 'search', 'status'));
    }

    public function show(string $entity, int $id)
    {
        [$model, $label, $titleField, $fields] = KetuaData::definition($entity);
        $record = KetuaData::query($entity)->findOrFail($id);
        return view('ketua.detail', compact('entity', 'label', 'fields', 'record'));
    }

    public function dss(DssLaporanService $laporan)
    {
        $hasil = DssHasil::with('user:id,fullname,prodi')->orderBy('peringkat')->paginate(20);
        $semua = DssHasil::with('user:id,fullname')->get();
        $peta = $laporan->petaDimensi($semua);
        $kriteria = DssKriteria::daftar();
        $ahp = DssAhp::terpakai();
        $charts = [['id'=>'ketuaBobot', 'title'=>'Bobot kriteria AHP', 'labels'=>$kriteria->pluck('nama')->all(), 'values'=>$kriteria->map(fn ($r) => round($r->bobot * 100, 2))->all(), 'score'=>true]];
        return view('ketua.dss', compact('hasil', 'peta', 'kriteria', 'ahp', 'charts') + ['terakhir'=>$laporan->terakhirDihitung()]);
    }

    public function hasil(int $id, DssLaporanService $laporan)
    {
        $hasil = DssHasil::with('user')->where('user_id', $id)->firstOrFail();
        $baris = $laporan->barisKriteria($hasil);
        $charts = [['id'=>'ketuaSkorDosen', 'title'=>'Skor normal per kriteria', 'labels'=>array_column($baris, 'nama'), 'values'=>array_column($baris, 'normal'), 'score'=>true]];
        return view('ketua.hasil', compact('hasil', 'baris', 'charts'));
    }

    public function akun(Request $request)
    {
        return view('ketua.akun', ['user'=>$request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('akunPassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ], [
            'current_password' => 'Password saat ini',
            'password' => 'Password baru',
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        TrustedDevice::forgetFor($user);

        $request->session()->regenerate();

        return redirect()->route('ketua.akun')->with('success', 'Password berhasil diperbarui.');
    }
}