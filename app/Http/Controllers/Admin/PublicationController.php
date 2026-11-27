<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\User;
use App\Rules\PersonName;
use App\Rules\DssClassification;
use App\Rules\SafeText;
use App\Services\PublicFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PublicationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeContentManager();

        $publications = Publication::query()
            ->with('recommender')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;

                $q->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhere('penulis', 'like', "%{$search}%")
                        ->orWhere('penerbit', 'like', "%{$search}%")
                        ->orWhere('doi', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->kategori))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $dosens = User::where('role', 'dosen')
            ->where('registration_status', 'approved')
            ->orderBy('fullname')
            ->get(['id', 'fullname', 'nip']);

        return view('admin.publications.index', [
            'publications' => $publications,
            'categories' => Publication::categories(),
            'statuses' => Publication::statuses(),
            'dosens' => $dosens,
        ]);
    }

    public function create()
    {
        $this->authorizeContentManager();

        $dosens = User::where('role', 'dosen')
            ->where('registration_status', 'approved')
            ->orderBy('fullname')
            ->get(['id', 'fullname', 'nip']);

        return view('admin.publications.create', [
            'publication' => new Publication([
                'status' => Publication::STATUS_DRAFT,
                'submission_type' => 'non_member',
            ]),
            'categories' => Publication::categories(),
            'statuses' => Publication::statuses(),
            'dosens' => $dosens,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeContentManager();

        $data = $this->validatedData($request);
        unset($data['pdf'], $data['thumbnail']);

        app(PublicFileService::class)->save(new Publication, $data, [
            'pdf_path' => [$request->file('pdf'), 'publications/pdf'],
            'thumbnail_path' => [$request->file('thumbnail'), 'publications/thumbnails'],
        ], function ($saved, array $previous) {
            app(\App\Services\ContentNotifier::class)->sync($saved, Auth::user(), $previous);
        });

        return redirect()->route('admin.publications.index')
            ->with('success', 'Publikasi berhasil ditambahkan.');
    }

    public function edit(Publication $publication)
    {
        $this->authorizeContentManager();

        $dosens = User::where('role', 'dosen')
            ->where('registration_status', 'approved')
            ->orderBy('fullname')
            ->get(['id', 'fullname', 'nip']);

        return view('admin.publications.edit', [
            'publication' => $publication,
            'categories' => Publication::categories(),
            'statuses' => Publication::statuses(),
            'dosens' => $dosens,
        ]);
    }

    public function update(Request $request, Publication $publication)
    {
        $this->authorizeContentManager();

        $data = $this->validatedData($request, $publication);
        unset($data['pdf'], $data['thumbnail']);

        app(PublicFileService::class)->save($publication, $data, [
            'pdf_path' => [$request->file('pdf'), 'publications/pdf'],
            'thumbnail_path' => [$request->file('thumbnail'), 'publications/thumbnails'],
        ], function ($saved, array $previous) {
            app(\App\Services\ContentNotifier::class)->sync($saved, Auth::user(), $previous);
        });

        return redirect()->route('admin.publications.index')
            ->with('success', 'Publikasi berhasil diperbarui.');
    }

    public function destroy(Publication $publication)
    {
        $this->authorizeContentManager();

        app(PublicFileService::class)->delete(
            $publication,
            ['pdf_path', 'thumbnail_path'],
            fn ($saved) => app(\App\Services\ContentNotifier::class)->forget($saved)
        );

        return redirect()->route('admin.publications.index')
            ->with('success', 'Publikasi berhasil dihapus.');
    }

    private function validatedData(Request $request, ?Publication $publication = null): array
    {
        DssClassification::prepare($request);
        $data = $request->validate([
            ...DssClassification::rules(),
            ...\App\Support\ContentParticipants::rules(),
            'submission_type' => ['nullable', 'in:member,non_member'],
            'user_id' => [
                'nullable',

                Rule::exists('users', 'id')->where('role', 'dosen'),
            ],
            'recommended_by' => ['nullable', 'string', 'min:3', 'max:100', new PersonName],
            'judul' => ['required', 'string', 'min:5', 'max:200', new SafeText],
            'penulis' => ['nullable', 'string', 'min:3', 'max:255', new PersonName],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'abstrak' => ['nullable', 'string', 'min:20', 'max:5000', new SafeText],
            'kategori' => ['nullable', Rule::in(Publication::categories())],
            'penerbit' => ['nullable', 'string', 'min:2', 'max:200', new SafeText],
            'doi' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\/:_()\-]+$/'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
            'status' => [
                'nullable',

                Rule::in(Publication::statuses()),
            ],
        ]);

        $data['submission_type'] = $data['submission_type'] ?? 'non_member';
        $data['status'] = $data['status'] ?? 'Publish';

        if ($data['submission_type'] === 'non_member') {
            $data['user_id'] = null;
        } else {
            $data['recommended_by'] = null;
            $data['status'] = Publication::STATUS_PUBLISH;
        }

        return \App\Support\ContentParticipants::prepare($data, $request, $publication);
    }

    private function authorizeContentManager(): void
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403);
        }
    }
}