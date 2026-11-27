<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Rules\SafeText;
use App\Services\PublicFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeContentManager();

        $news = News::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->where('judul', 'like', "%{$request->search}%")
                        ->orWhere('konten', 'like', "%{$request->search}%")
                        ->orWhere('kategori', 'like', "%{$request->search}%");
                });
            })
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->kategori))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.news.index', [
            'news' => $news,
            'statuses' => News::statuses(),
            'categories' => News::categories(),
        ]);
    }

    public function create()
    {
        $this->authorizeContentManager();

        return view('admin.news.create', [
            'news' => new News(['status' => News::STATUS_DRAFT]),
            'statuses' => News::statuses(),
            'categories' => News::categories(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeContentManager();

        $data = $this->validatedData($request);
        unset($data['thumbnail']);

        app(PublicFileService::class)->save(new News, $data, [
            'thumbnail_path' => [$request->file('thumbnail'), 'news/thumbnails'],
        ]);

        return redirect()->route('admin.news.index')
            ->with('success', 'Berita berhasil ditambahkan.');
    }

    public function edit(News $news)
    {
        $this->authorizeContentManager();

        return view('admin.news.edit', [
            'news' => $news,
            'statuses' => News::statuses(),
            'categories' => News::categories(),
        ]);
    }

    public function update(Request $request, News $news)
    {
        $this->authorizeContentManager();

        $data = $this->validatedData($request, $news);
        unset($data['thumbnail']);

        app(PublicFileService::class)->save($news, $data, [
            'thumbnail_path' => [$request->file('thumbnail'), 'news/thumbnails'],
        ]);

        return redirect()->route('admin.news.index')
            ->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(News $news)
    {
        $this->authorizeContentManager();

        app(PublicFileService::class)->delete($news, ['thumbnail_path']);

        return redirect()->route('admin.news.index')
            ->with('success', 'Berita berhasil dihapus.');
    }

    private function validatedData(Request $request, ?News $news = null): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'min:3', 'max:100', new SafeText],
            'kategori' => ['nullable', Rule::in(News::categories())],
            'konten' => ['nullable', 'string', 'min:20', 'max:5000', new SafeText(false)],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
            'status' => ['nullable', Rule::in(News::statuses())],
        ]);
        $data['status'] = $data['status'] ?? $news?->status ?? News::STATUS_DRAFT;

        return $data;
    }

    private function authorizeContentManager(): void
    {
        if (! Auth::check() || ! in_array(Auth::user()->role, ['admin', 'content_creator'], true)) {
            abort(403);
        }
    }
}
