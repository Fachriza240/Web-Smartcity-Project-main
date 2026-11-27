<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesAktivitasDosen;
use App\Models\AktivitasDosen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DosenAktivitasController extends Controller
{
    use ValidatesAktivitasDosen;

    public function index(Request $request)
    {
        $jenis = (string) $request->query('jenis', '');
        $jenisDipilih = in_array($jenis, AktivitasDosen::jenisKeys(), true) ? $jenis : '';

        $aktivitas = AktivitasDosen::milik(Auth::user())
            ->when($jenisDipilih !== '', fn ($q) => $q->where('jenis', $jenisDipilih))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('halaman-dosen.konten.aktivitas-index', [
            'aktivitas' => $aktivitas,
            'dosens' => \App\Support\ContentParticipants::dosens(),
            'jenisList' => AktivitasDosen::jenisList(),
            'jenisDipilih' => $jenisDipilih,
            'tahunMulai' => AktivitasDosen::tahunMulai(),
        ]);
    }

    public function show(AktivitasDosen $aktivitas)
    {
        abort_unless(AktivitasDosen::milik(Auth::user())->whereKey($aktivitas->id)->exists(), 404);
        return view('halaman-dosen.konten.aktivitas-show', compact('aktivitas'));
    }

    public function create(Request $request)
    {
        $jenis = (string) $request->query('jenis', '');

        return view('halaman-dosen.konten.aktivitas-form', [
            'aktivitas' => new AktivitasDosen([
                'jenis' => in_array($jenis, AktivitasDosen::jenisKeys(), true) ? $jenis : null,
                'tahun' => null,
                'peran' => null,
                'status' => AktivitasDosen::STATUS_PUBLISH,
            ]),
            'dosens' => \App\Support\ContentParticipants::dosens(),
            'mode' => 'create',
            'tahunMulai' => AktivitasDosen::tahunMulai(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasiAktivitas($request, null, Auth::id());
        $data['user_id'] = Auth::id();
        $data['status'] = AktivitasDosen::STATUS_PUBLISH;

        app(\App\Services\PublicFileService::class)->save(new AktivitasDosen, $data, [], function ($saved, array $previous) {
            app(\App\Services\ContentNotifier::class)->sync($saved, Auth::user(), $previous);
        });

        return redirect()->route('dosen.aktivitas.index')
            ->with('success', 'Aktivitas berhasil ditambahkan.');
    }

    public function edit(AktivitasDosen $aktivitas)
    {
        $this->authorizeOwner($aktivitas);

        return view('halaman-dosen.konten.aktivitas-form', [
            'aktivitas' => $aktivitas,
            'dosens' => \App\Support\ContentParticipants::dosens(),
            'mode' => 'edit',
            'tahunMulai' => AktivitasDosen::tahunMulai(),
        ]);
    }

    public function update(Request $request, AktivitasDosen $aktivitas)
    {
        $this->authorizeOwner($aktivitas);

        $data = $this->validasiAktivitas($request, $aktivitas, Auth::id());
        $data['status'] = AktivitasDosen::STATUS_PUBLISH;

        app(\App\Services\PublicFileService::class)->save($aktivitas, $data, [], function ($saved, array $previous) {
            app(\App\Services\ContentNotifier::class)->sync($saved, Auth::user(), $previous);
        });

        return redirect()->route('dosen.aktivitas.index')
            ->with('success', 'Aktivitas berhasil diperbarui.');
    }

    public function destroy(AktivitasDosen $aktivitas)
    {
        $this->authorizeOwner($aktivitas);

        app(\App\Services\PublicFileService::class)->delete($aktivitas, [], fn ($saved) => app(\App\Services\ContentNotifier::class)->forget($saved));

        return redirect()->route('dosen.aktivitas.index')
            ->with('success', 'Aktivitas berhasil dihapus.');
    }

    private function authorizeOwner(AktivitasDosen $aktivitas): void
    {
        abort_unless($aktivitas->isOwnedBy(Auth::user()), 403);
    }
}