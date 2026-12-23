<?php

namespace App\Http\Controllers;

use App\Models\Hki;
use Illuminate\Http\Request;

class HkiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $jenis = $request->query('jenis', '');
        $jenis = is_string($jenis) && in_array($jenis, Hki::JENIS, true) ? $jenis : '';

        $hkis = Hki::published()->with('recommender:id,fullname')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('judul_sertifikat', 'like', '%'.$search.'%')
                ->orWhere('pencipta', 'like', '%'.$search.'%')
                ->orWhere('nomor_sertifikat', 'like', '%'.$search.'%')))
            ->when($jenis !== '', fn ($query) => $query->where('jenis_sertifikat', $jenis))
            ->orderByDesc('tgl_terbit')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        return view('hki.index', compact('hkis', 'search', 'jenis'));
    }
}
