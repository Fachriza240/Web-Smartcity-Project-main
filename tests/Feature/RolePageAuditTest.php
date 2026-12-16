<?php

namespace Tests\Feature;

use App\Models\AktivitasDosen;
use App\Models\DssAhp;
use App\Models\Hki;
use App\Models\News;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Project;
use App\Models\Publication;
use App\Models\StatistikProyek;
use App\Models\Team;
use App\Models\User;
use App\Support\KetuaData;
use App\Services\DssHitungService;
use Database\Seeders\DssKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolePageAuditTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return array_combine(['guest', 'admin', 'content_creator', 'dosen', 'ketua'], array_map(fn ($role) => [$role], ['guest', 'admin', 'content_creator', 'dosen', 'ketua']));
    }

    #[DataProvider('roles')]
    public function test_empty_lists_remain_accessible_for_each_role(string $role): void
    {
        if ($role !== 'guest') {
            $this->actingAs(User::factory()->create(['role' => $role, 'registration_status' => 'approved']));
        }
        $pages = ['/program-user', '/project-user', '/news-user', '/publication-user', '/aktivitas', '/mitra-user', '/team-user', '/cari?q=kosong'];
        if ($role === 'admin' || $role === 'content_creator') {
            $panel = $role === 'admin' ? 'admin' : 'creator';
            foreach (['programs', 'projects', 'news', 'partners'] as $resource) {
                $pages[] = "/{$panel}/{$resource}";
            }
        } elseif ($role === 'dosen') {
            array_push($pages, '/dosen/publikasi', '/dosen/hki', '/dosen/aktivitas', '/dosen/kelola/program', '/dosen/kelola/proyek', '/dosen/kelola/mitra', '/dosen/notifications');
        } elseif ($role === 'ketua') {
            array_push($pages, '/ketua/dashboard', '/ketua/dss');
        }
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_publication_list_only_links_to_downloads_with_a_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pdfs/audit.pdf', '%PDF-1.4 audit');
        $withFile = Publication::create(['judul' => 'Publikasi dengan PDF', 'status' => 'Publish', 'pdf_path' => 'pdfs/audit.pdf']);
        $withoutFile = Publication::create(['judul' => 'Publikasi tanpa PDF', 'status' => 'Publish']);
        $this->get('/publication-user')->assertOk()
            ->assertSee(route('publications.download', $withFile), false)
            ->assertDontSee(route('publications.download', $withoutFile), false)
            ->assertSee(route('publications.show', $withoutFile), false);
        $this->get(route('publications.download', $withFile))->assertDownload('publikasi-dengan-pdf.pdf');
    }

    #[DataProvider('roles')]
    public function test_pages_links_forms_and_button_targets_for_each_role(string $role): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']);
        User::factory()->create(['role' => 'dosen', 'registration_status' => 'pending']);
        $this->seed(DssKriteriaSeeder::class);
        $records = [
            'programs' => Program::create(['judul' => 'Program Audit', 'status' => 'Publish']),
            'projects' => Project::create(['judul' => 'Proyek Audit', 'status' => 'Publish']),
            'news' => News::create(['judul' => 'Berita Audit', 'status' => 'Publish']),
            'partners' => Partner::create(['nama' => 'Mitra Audit', 'status' => 'Publish']),
            'teams' => Team::create(['nama' => 'Tim Audit', 'status' => 'Publish']),
            'publications' => Publication::create(['judul' => 'Publikasi Audit', 'user_id' => $dosen->id, 'submission_type' => 'member', 'kategori' => 'Jurnal', 'status' => 'Publish']),
            'hki' => Hki::create(['judul_sertifikat' => 'HKI Audit', 'user_id' => $dosen->id, 'submission_type' => 'member', 'jenis_sertifikat' => 'Hak Cipta', 'status' => 'Publish']),
            'aktivitas-dosen' => AktivitasDosen::create(['judul' => 'Aktivitas Audit', 'user_id' => $dosen->id, 'jenis' => 'penelitian', 'status' => 'Publish']),
            'statistik-proyek' => StatistikProyek::create(['nama' => 'Statistik Audit', 'tipe' => 'nasional']),
        ];
        foreach (['programs', 'projects', 'partners'] as $key) {
            $records[$key]->forceFill(['submitted_by' => $dosen->id])->save();
        }
        DssAhp::create([
            'matriks' => ['kriteria' => ['C1', 'C2', 'C3', 'C4', 'C5'], 'nilai' => array_fill(0, 5, array_fill(0, 5, 1))],
            'bobot' => array_fill_keys(['C1', 'C2', 'C3', 'C4', 'C5'], 0.2),
            'lambda_max' => 5, 'ci' => 0, 'cr' => 0, 'konsisten' => true, 'aktif' => true,
            'dibuat_oleh' => $dosen->id,
        ]);
        app(DssHitungService::class)->hitungSemua();

        if ($role !== 'guest') {
            $actor = $role === 'dosen' ? $dosen : User::factory()->create(['role' => $role, 'registration_status' => 'approved']);
            $this->actingAs($actor);
        }

        $pages = ['/', '/about-user', '/program-user', '/project-user', '/news-user', '/publication-user', '/aktivitas', '/team-user', '/mitra-user', '/kontak', '/cari?q=Audit', '/biografi-user/'.$dosen->id];
        $pages[] = route('news.show', $records['news']);
        $pages[] = route('publications.show', $records['publications']);
        $pages[] = route('hki.show', $records['hki']);
        $pages[] = route('activities.show', $records['aktivitas-dosen']);

        if ($role === 'guest') {
            array_push($pages, '/login', '/registrasi', '/lupa-password', '/reset-password/audit-token?email=audit@example.com');
        } elseif (in_array($role, ['admin', 'content_creator'], true)) {
            $panel = $role === 'admin' ? 'admin' : 'creator';
            array_push($pages, $role === 'admin' ? '/beranda-admin' : '/beranda-creator', "/{$panel}/akun", "/{$panel}/settings");
            $resources = $role === 'admin' ? ['programs', 'projects', 'news', 'partners', 'teams', 'publications', 'hki', 'aktivitas-dosen'] : ['programs', 'projects', 'news', 'partners'];
            foreach ($resources as $resource) {
                array_push($pages, "/{$panel}/{$resource}", "/{$panel}/{$resource}/create", "/{$panel}/{$resource}/{$records[$resource]->id}/edit");
            }
            if ($role === 'admin') {
                array_push($pages, '/admin/validasi-registrasi', '/admin/dosen-accounts', '/admin/dosen-accounts/create', '/admin/dosen-accounts/'.$dosen->id, '/admin/dosen-accounts/'.$dosen->id.'/edit', '/admin/statistik-proyek', '/admin/statistik-proyek/'.$records['statistik-proyek']->id.'/edit', '/admin/dss/bobot', '/admin/dss/hasil', '/admin/dss/peta-kompetensi', '/admin/hki/'.$records['hki']->id, '/admin/aktivitas-dosen/'.$records['aktivitas-dosen']->id);
                $pages[] = '/admin/dss/hasil/'.$dosen->id;
            }
        } elseif ($role === 'dosen') {
            array_push($pages, '/beranda-dosen', '/about-dosen', '/program-dosen', '/project-dosen', '/news-dosen', '/team-dosen', '/mitra-dosen', '/biografi-dosen/'.$dosen->id, '/profil-dosen', '/dosen/notifications');
            foreach (['publikasi' => 'publications', 'hki' => 'hki', 'aktivitas' => 'aktivitas-dosen'] as $resource => $key) {
                array_push($pages, "/dosen/{$resource}", "/dosen/{$resource}/create", "/dosen/{$resource}/{$records[$key]->id}/edit");
            }
            $pages[] = '/dosen/aktivitas/'.$records['aktivitas-dosen']->id;
            foreach (['program' => 'programs', 'proyek' => 'projects', 'mitra' => 'partners'] as $resource => $key) {
                array_push($pages, "/dosen/kelola/{$resource}", "/dosen/kelola/{$resource}/create", "/dosen/kelola/{$resource}/{$records[$key]->id}/edit");
            }
        } else {
            array_push($pages, '/ketua/dashboard', '/ketua/dss', '/ketua/akun');
            $pages[] = '/ketua/dss/'.$dosen->id;
            foreach (KetuaData::definitions() as $entity => $definition) {
                $record = KetuaData::query($entity)->firstOrFail();
                array_push($pages, "/ketua/data/{$entity}", "/ketua/data/{$entity}/{$record->id}");
            }
        }

        $checkedLinks = [];
        foreach ($pages as $page) {
            $response = $this->get($page);
            $response->assertOk();
            $html = $response->getContent();
            $dom = new \DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(1, $xpath->query('//meta[@name="viewport"]')->length, $role.' '.$page);

            foreach ($xpath->query('//a[@href] | //form | //button[@formaction]') as $element) {
                $attribute = match ($element->tagName) { 'form' => 'action', 'button' => 'formaction', default => 'href' };
                $target = trim($element->getAttribute($attribute));
                if ($target === '' || str_starts_with($target, '#') || preg_match('/^(mailto:|tel:|javascript:)/i', $target)) {
                    continue;
                }
                $host = parse_url($target, PHP_URL_HOST);
                if ($host && $host !== parse_url(url('/'), PHP_URL_HOST)) {
                    continue;
                }
                $path = parse_url($target, PHP_URL_PATH) ?: '/';
                if (str_starts_with($path, '/storage/') || str_starts_with($path, '/img/')) {
                    continue;
                }
                $method = 'GET';
                if ($element->tagName === 'form') {
                    $method = strtoupper($element->getAttribute('method') ?: 'GET');
                    foreach ($element->getElementsByTagName('input') as $input) {
                        if ($input->getAttribute('name') === '_method') {
                            $method = strtoupper($input->getAttribute('value'));
                        }
                    }
                } elseif ($element->tagName === 'button') {
                    $method = 'POST';
                }
                try {
                    $matched = Route::getRoutes()->match(Request::create($target, $method));
                    $this->assertNotNull($matched, $role.' '.$page.' '.$method.' '.$target);
                } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                    $this->fail($role.' '.$page.' references an unavailable route: '.$method.' '.$target);
                }
                if ($element->tagName === 'a' && ! isset($checkedLinks[$target])) {
                    $linked = $this->get($target);
                    $this->assertLessThan(400, $linked->getStatusCode(), $role.' '.$page.' links to inaccessible page '.$target);
                    $checkedLinks[$target] = true;
                }
            }

            foreach ($xpath->query('//*[@data-bs-target or @data-open or @data-tab-target]') as $button) {
                $target = $button->getAttribute('data-bs-target') ?: $button->getAttribute('data-open') ?: '#'.$button->getAttribute('data-tab-target');
                $this->assertNotNull($dom->getElementById(ltrim($target, '#')), $role.' '.$page.' missing target '.$target);
            }

            if ($directory = getenv('SMARTCITY_AUDIT_DIR')) {
                File::ensureDirectoryExists($directory);
                $name = $role.'-'.md5($page).'.html';
                File::put($directory.'/'.$name, $html);
                File::append($directory.'/pages.jsonl', json_encode(['role' => $role, 'url' => $page, 'file' => $name]).PHP_EOL);
            }
        }
    }
}
