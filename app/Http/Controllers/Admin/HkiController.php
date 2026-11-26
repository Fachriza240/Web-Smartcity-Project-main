<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hki;
use App\Models\User;
use App\Rules\PersonName;
use App\Rules\DssClassification;
use App\Rules\SafeText;
use App\Services\HkiNotifier;
use App\Services\PublicFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class HkiController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $hkis = Hki::query()
            ->when($request->filled('search'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('judul_sertifikat', 'like', "%{$request->search}%")
                    ->orWhere('nomor_sertifikat', 'like', "%{$request->search}%")
                    ->orWhere('pencipta', 'like', "%{$request->search}%");
            }))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_sertifikat', $request->jenis))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.hki.index', [
            'hkis' => $hkis,
            'statuses' => Hki::statuses(),
            'jenis' => Hki::JENIS,
            'dosens' => $this->approvedDosens(),
        ]);
    }

    public function show(Hki $hki)
    {
        $this->authorizeAdmin();
        return view('admin.hki.show', compact('hki'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        return view('admin.hki.create', [
            'hki' => new Hki([
                'status' => Hki::STATUS_DRAFT,
                'submission_type' => 'non_member',
            ]),
            'statuses' => Hki::statuses(),
            'jenis' => Hki::JENIS,
            'dosens' => $this->approvedDosens(),
        ]);
    }

    public function store(Request $request, HkiNotifier $notifier)
    {
        $this->authorizeAdmin();

        $data = $this->validatedData($request);
        unset($data['file_sertifikat']);

        app(PublicFileService::class)->save(new Hki, $data, [
            'file_sertifikat' => [$request->file('file_sertifikat'), 'hki/sertifikat'],
        ], function (Hki $saved, array $previous) use ($notifier) {
            $notifier->sync($saved, Auth::user(), $previous['pencipta'] ?? null, isset($previous['smartcity_contributors']) ? json_decode($previous['smartcity_contributors'], true) : null, $previous['user_id'] ?? null);
        });

        return redirect()->route('admin.hki.index')
            ->with('success', 'HKI berhasil ditambahkan.');
    }

    public function edit(Hki $hki)
    {
        $this->authorizeAdmin();

        return view('admin.hki.edit', [
            'hki' => $hki,
            'statuses' => Hki::statuses(),
            'jenis' => Hki::JENIS,
            'dosens' => $this->approvedDosens(),
        ]);
    }

    public function update(Request $request, Hki $hki, HkiNotifier $notifier)
    {
        $this->authorizeAdmin();

        $data = $this->validatedData($request, $hki);
        unset($data['file_sertifikat']);

        app(PublicFileService::class)->save($hki, $data, [
            'file_sertifikat' => [$request->file('file_sertifikat'), 'hki/sertifikat'],
        ], function (Hki $saved, array $previous) use ($notifier) {
            $notifier->sync($saved, Auth::user(), $previous['pencipta'] ?? null, isset($previous['smartcity_contributors']) ? json_decode($previous['smartcity_contributors'], true) : null, $previous['user_id'] ?? null);
        });

        return redirect()->route('admin.hki.index')
            ->with('success', 'HKI berhasil diperbarui.');
    }

    public function destroy(Hki $hki, HkiNotifier $notifier)
    {
        $this->authorizeAdmin();

        app(PublicFileService::class)->delete(
            $hki,
            ['file_sertifikat'],
            fn (Hki $saved) => $notifier->forget($saved)
        );

        return redirect()->route('admin.hki.index')
            ->with('success', 'HKI berhasil dihapus.');
    }

    private function validatedData(Request $request, ?Hki $hki = null): array
    {
        DssClassification::prepare($request);
        $data = $request->validate([
            ...DssClassification::rules(),
            ...\App\Support\HkiParticipants::rules(),
            'nomor_sertifikat' => [
                'nullable',
                'string',
                'min:3',
                'max:100',
                'regex:/^[A-Za-z0-9.\/\-\s]+$/',
                Rule::unique('hkis', 'nomor_sertifikat')->ignore($hki?->id),
            ],
            'tgl_terbit' => ['nullable', 'date'],
            'judul_sertifikat' => ['required', 'string', 'min:5', 'max:200', new SafeText],
            'jenis_sertifikat' => ['nullable', Rule::in(Hki::JENIS)],
            'pencipta' => ['nullable', 'string', 'min:3', 'max:2000', new PersonName],
            'submission_type' => ['nullable', 'in:member,non_member'],
            'user_id' => [
                'nullable',

                Rule::exists('users', 'id')->where('role', 'dosen'),
            ],
            'recommended_by' => ['nullable', 'string', 'min:3', 'max:100', new PersonName],
            'file_sertifikat' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'status' => [
                'nullable',

                Rule::in(Hki::statuses()),
            ],
        ]);

        $data['submission_type'] = $data['submission_type'] ?? 'non_member';
        $data['status'] = $data['status'] ?? 'Publish';

        if ($data['submission_type'] === 'non_member') {
            $data['user_id'] = null;
        } else {
            $data['recommended_by'] = null;
            $data['status'] = Hki::STATUS_PUBLISH;
        }

        return \App\Support\HkiParticipants::prepare($data, $request, $hki);
    }

    private function approvedDosens()
    {
        return User::where('role', 'dosen')
            ->where('registration_status', User::STATUS_APPROVED)
            ->orderBy('fullname')
            ->get(['id', 'fullname', 'nip', 'prodi', 'fakultas']);
    }

    private function authorizeAdmin(): void
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403);
        }
    }
}