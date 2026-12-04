<?php

namespace App\Http\Controllers;

use App\Models\AktivitasDosen;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $jenis = $request->query('jenis', '');
        $jenis = is_string($jenis) && in_array($jenis, AktivitasDosen::jenisKeys(), true) ? $jenis : '';
        $tahun = $request->query('tahun');
        $tahun = is_scalar($tahun) ? filter_var($tahun, FILTER_VALIDATE_INT) : false;
        $tahun = $tahun && $tahun >= 1900 && $tahun <= now()->year + 1 ? $tahun : null;

        $activities = AktivitasDosen::published()->with('user:id,fullname')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('judul', 'like', '%' . $search . '%')
                ->orWhere('mitra', 'like', '%' . $search . '%')
                ->orWhereHas('user', fn ($user) => $user->where('fullname', 'like', '%' . $search . '%'))))
            ->when($jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->when($tahun !== null, fn ($query) => $query->where('tahun', $tahun))
            ->orderByDesc('tahun')->orderByDesc('id')->paginate(12)->withQueryString();
        $years = AktivitasDosen::published()->whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        $dosens = User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)->get(['id', 'fullname']);

        return view('activities.index', compact('activities', 'years', 'dosens', 'search', 'jenis', 'tahun'));
    }

    public function show(AktivitasDosen $aktivitas)
    {
        abort_unless($aktivitas->status === AktivitasDosen::STATUS_PUBLISH, 404);
        $aktivitas->load('user:id,fullname');
        return view('activities.show', compact('aktivitas'));
    }
}
