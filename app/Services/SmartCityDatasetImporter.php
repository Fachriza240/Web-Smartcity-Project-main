<?php

namespace App\Services;

use App\Models\AktivitasDosen;
use App\Models\Hki;
use App\Models\News;
use App\Models\Partner;
use App\Models\Program;
use App\Models\Project;
use App\Models\StatistikProyek;
use App\Models\Publication;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SmartCityDatasetImporter
{
    private Collection $roster;
    private array $files = [];
    private array $galleries = [];
    private bool $preserveExisting = false;

    public function import(array $sheets, bool $preserveExisting = false): array
    {
        $this->preserveExisting = $preserveExisting;
        foreach ($sheets as $tab => $rows) {
            $sheets[$tab] = array_map(fn ($row) => $this->cleanRow($tab, $row), $rows);
        }
        return DB::transaction(function () use ($sheets) {
            $manifest = database_path('seeders/data/dataset_files.json');
            $this->files = is_file($manifest) ? json_decode(file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR) : [];
            $galleryManifest = database_path('seeders/data/dataset_galleries.json');
            $this->galleries = is_file($galleryManifest) ? json_decode(file_get_contents($galleryManifest), true, 512, JSON_THROW_ON_ERROR) : [];
            $this->roster = collect();
            $counts = [];
            $groups = collect($sheets['Dosen'] ?? [])->groupBy(fn ($row) => $this->nameKey($row['A']));
            foreach ($groups as $group) {
                $row = array_replace(...$group->map(fn ($item) => array_filter($item, fn ($value) => $value !== null && $value !== ''))->all());
                $email = $this->officialEmail($row['B'] ?? null);
                $key = sha1('Dosen:' . $this->nameKey($row['A']));
                $user = User::where('dataset_key', $key)->first();
                if (! $user && $email) {
                    $user = User::where(User::emailCredential($email))->first();
                }
                $user ??= new User;
                abort_if($user->exists && $user->role !== 'dosen', 422, 'Email dosen dipakai role lain.');
                if (! $user->exists) {
                    $user->forceFill([
                        'role' => 'dosen',
                        'email' => $email,
                        'password' => $email ? 'Aa123456!!' : Str::random(48),
                        'skip_login_confirmation' => (bool) $email,
                        'registration_status' => User::STATUS_APPROVED,
                        'is_active' => true,
                        'last_login_at' => $email ? now() : null,
                    ]);
                } elseif (! $user->email && $email) {
                    $user->forceFill($this->preserveExisting ? ['email' => $email] : [
                        'email' => $email,
                        'password' => 'Aa123456!!',
                        'skip_login_confirmation' => true,
                        'last_login_at' => now(),
                    ]);
                }
                $nip = $this->text($row, 'I');
                $nip = $nip ? preg_replace('/\.0$/', '', $nip) : null;
                $nip = $nip && preg_match('/^[0-9]{4,30}$/', $nip) ? $nip : null;
                $payload = $this->payload('Dosen', $row);
                $payload['rows'] = $group->keyBy('_row')->all();
                $user->forceFill($this->preserve($user, [
                    'dataset_key' => $key,
                    'dataset_payload' => $payload,
                    'fullname' => $this->text($row, 'A'),
                    'prodi' => $this->text($row, 'C'),
                    'fakultas' => $this->text($row, 'D'),
                    'bidang_penelitian' => $this->text($row, 'E'),
                    'bio' => $this->text($row, 'F'),
                    'foto' => $this->file($row, 'G'),
                    'nip' => $nip,
                ] + \App\Support\DosenProfile::source($row)))->save();
                $this->roster->put($this->nameKey($row['A']), $user);
            }
            $counts['Dosen'] = $this->roster->count();

            foreach ($sheets['Publikasi'] ?? [] as $row) {
                $owner = $this->owner($row);
                $members = \App\Support\ContentParticipants::source([$this->text($row, 'D'), $this->text($row, 'R')], $this->roster);
                $data = [
                    'judul' => $this->text($row, 'C'),
                    'penulis' => $this->text($row, 'D'),
                    'tahun' => $this->integer($row, 'E'),
                    'kategori' => $this->text($row, 'F') === 'Proceedings' ? 'Conference' : $this->text($row, 'F'),
                    'abstrak' => $this->text($row, 'G'),
                    'penerbit' => $this->text($row, 'H'),
                    'doi' => preg_replace('~^https?://(?:dx\.)?doi\.org/~i', '', $this->text($row, 'I') ?? '') ?: null,
                    'pdf_path' => $this->file($row, 'N'),
                    'thumbnail_path' => $this->file($row, 'O'),
                    'smartcity_contributors' => array_values(array_unique(array_merge($this->contributors($row, ['A', 'D', 'R']), $members['ids']))),
                    'external_contributors' => $members['external'],
                ] + $this->classification($row, ['J', 'K'], ['L', 'M']) + $this->ownership($row, $owner);
                $record = Publication::where('dataset_key', sha1('Publikasi:' . $row['_row']))->first();
                $record ??= Publication::whereRaw('LOWER(judul) = ?', [mb_strtolower($data['judul'])])
                    ->where('tahun', $data['tahun'])->first() ?? new Publication;
                $this->save($record, 'Publikasi', $row, $data);
            }
            foreach ($sheets['HKI'] ?? [] as $row) {
                $owner = $this->owner($row);
                $members = \App\Support\HkiParticipants::source([$this->text($row, 'G'), $this->text($row, 'O')], $this->roster);
                $data = [
                    'nomor_sertifikat' => $this->text($row, 'C'),
                    'tgl_terbit' => $this->date($this->text($row, 'D')),
                    'judul_sertifikat' => $this->text($row, 'E'),
                    'jenis_sertifikat' => $this->text($row, 'F'),
                    'pencipta' => $this->text($row, 'G'),
                    'file_sertifikat' => $this->file($row, 'L'),
                    'smartcity_contributors' => array_values(array_unique(array_merge($this->contributors($row, ['A', 'G', 'O']), $members['ids']))),
                    'external_contributors' => $members['external'],
                ] + $this->classification($row, ['H', 'I'], ['J', 'K']) + $this->ownership($row, $owner);
                $record = Hki::where('dataset_key', sha1('HKI:' . $row['_row']))->first();
                if (! $record && $data['nomor_sertifikat']) {
                    $record = Hki::where('nomor_sertifikat', $data['nomor_sertifikat'])->first();
                }
                $this->save($record ?? new Hki, 'HKI', $row, $data);
            }
            foreach ($sheets['Aktivitas'] ?? [] as $row) {
                $owner = $this->owner($row);
                $members = \App\Support\ContentParticipants::source($this->text($row, 'Q') ?? '', $this->roster);
                $jenis = array_search($this->text($row, 'D'), AktivitasDosen::jenisList(), true) ?: null;
                $subjenis = array_search($this->text($row, 'H'), AktivitasDosen::subJenisList((string) $jenis), true) ?: null;
                $data = [
                    'user_id' => $owner?->id,
                    'judul' => $this->text($row, 'C'),
                    'smartcity_contributors' => array_values(array_unique(array_merge($this->contributors($row, ['A', 'Q']), $members['ids']))),
                    'external_contributors' => $members['external'],
                    'jenis' => $jenis,
                    'tahun' => $this->integer($row, 'E'),
                    'skala' => array_search($this->text($row, 'F'), AktivitasDosen::skalaList(), true) ?: null,
                    'peran' => array_search($this->text($row, 'G'), AktivitasDosen::peranList(), true) ?: null,
                    'sub_jenis' => $subjenis,
                    'mitra' => $this->text($row, 'I'),
                    'berkelanjutan' => mb_strtolower($this->text($row, 'J') ?? '') === 'ya',
                    'keterangan' => $this->text($row, 'K'),
                    'status' => 'Publish',
                ] + $this->classification($row, ['L', 'M'], ['N', 'O']);
                $record = AktivitasDosen::firstOrNew(['dataset_key' => sha1('Aktivitas:' . $row['_row'])]);
                $this->save($record, 'Aktivitas', $row, $data);
            }
            foreach ($sheets['Tim'] ?? [] as $row) {
                $record = Team::firstOrNew(['dataset_key' => sha1('Tim:' . $row['_row'])]);
                $this->save($record, 'Tim', $row, [
                    'nama' => $this->text($row, 'A'),
                    'tipe' => $this->text($row, 'B'),
                    'jabatan' => $this->text($row, 'C'),
                    'bidang' => $this->text($row, 'D'),
                    'foto_path' => $this->file($row, 'E'),
                    'email' => $this->text($row, 'F'),
                    'telepon' => $this->text($row, 'G'),
                    'linkedin' => $this->file($row, 'H'),
                    'instagram' => $this->text($row, 'I'),
                    'github' => $this->text($row, 'J'),
                    'urutan' => $this->integer($row, 'K') ?? $record->urutan ?? 0,
                    'status' => 'Publish',
                ]);
            }
            foreach ($sheets['Berita'] ?? [] as $row) {
                $record = $this->catalogRecord(News::class, 'Berita', $row, 'judul');
                $this->save($record, 'Berita', $row, [
                    'judul' => $this->text($row, 'A'),
                    'kategori' => $this->text($row, 'B'),
                    'konten' => $this->text($row, 'C'),
                    'thumbnail_path' => $this->file($row, 'D'),
                    'status' => 'Publish',
                ]);
            }
            foreach ($sheets['Program'] ?? [] as $row) {
                $record = $this->catalogRecord(Program::class, 'Program', $row, 'judul');
                $this->save($record, 'Program', $row, [
                    'judul' => $this->text($row, 'A'),
                    'deskripsi' => $this->text($row, 'B'),
                    'thumbnail_path' => $this->file($row, 'C'),
                    'urutan' => $this->integer($row, 'D') ?? $record->urutan ?? 0,
                    'status' => 'Publish',
                ]);
            }
            foreach ($sheets['Proyek'] ?? [] as $row) {
                $record = $this->catalogRecord(Project::class, 'Proyek', $row, 'judul');
                $this->save($record, 'Proyek', $row, [
                    'judul' => $this->text($row, 'A'),
                    'deskripsi' => $this->text($row, 'B'),
                    'kategori' => $this->text($row, 'C'),
                    'partner' => $this->text($row, 'D'),
                    'tahun' => $this->integer($row, 'E'),
                    'thumbnail_path' => $this->file($row, 'F'),
                    'gallery_paths' => array_values(array_filter(array_map(fn ($url) => $this->file(['url' => $url], 'url'), $this->galleries[$this->text($row, 'G')] ?? []))),
                    'dokumen_path' => $this->file($row, 'H'),
                    'status' => 'Publish',
                ]);
            }
            foreach ($sheets['Mitra'] ?? [] as $row) {
                $record = $this->catalogRecord(Partner::class, 'Mitra', $row, 'nama');
                $this->save($record, 'Mitra', $row, [
                    'nama' => $this->text($row, 'A'),
                    'deskripsi' => $this->text($row, 'B'),
                    'website' => $this->text($row, 'C'),
                    'logo_path' => $this->file($row, 'D'),
                    'urutan' => $this->integer($row, 'E') ?? $record->urutan ?? 0,
                    'status' => 'Publish',
                ]);
            }
            foreach ($sheets['Statistik Proyek'] ?? [] as $row) {
                $tipe = array_search($this->text($row, 'A'), StatistikProyek::tipes(), true);
                if ($tipe === false) {
                    throw new \RuntimeException('Tipe statistik proyek tidak dikenali pada baris ' . $row['_row']);
                }
                $record = StatistikProyek::where('dataset_key', sha1('Statistik Proyek:' . $row['_row']))->first()
                    ?? StatistikProyek::where('tipe', $tipe)->where('nama', $this->text($row, 'B'))->first()
                    ?? new StatistikProyek;
                $this->save($record, 'Statistik Proyek', $row, [
                    'tipe' => $tipe,
                    'nama' => $this->text($row, 'B'),
                    'urutan' => $this->integer($row, 'C') ?? $record->urutan ?? 0,
                ]);
            }
            foreach (['Publikasi' => Publication::class, 'HKI' => Hki::class, 'Aktivitas' => AktivitasDosen::class, 'Tim' => Team::class, 'Berita' => News::class, 'Program' => Program::class, 'Proyek' => Project::class, 'Mitra' => Partner::class, 'Statistik Proyek' => StatistikProyek::class] as $tab => $model) {
                $counts[$tab] = $model::whereNotNull('dataset_key')->count();
            }

            return $counts;
        });
    }

    private function save($record, string $tab, array $row, array $data): void
    {
        if ($record->exists && $record->smartcity_contributors) {
            $data['smartcity_contributors'] = array_values(array_unique(array_merge($record->smartcity_contributors, $data['smartcity_contributors'] ?? [])));
        }
        if ($record->exists && array_key_exists('external_contributors', $data)) {
            $members = \App\Support\ContentParticipants::source([
                $data['external_contributors'] ?? null,
                \App\Support\DatasetNotes::participants($record->external_contributors),
            ], $this->roster);
            $data['external_contributors'] = $members['external'];
            $data['smartcity_contributors'] = array_values(array_unique(array_merge($data['smartcity_contributors'] ?? [], $members['ids'])));
        }
        $payload = $record->dataset_payload ?? $this->payload($tab, $row);
        foreach ($payload['rows'] ?? [] as $number => $source) {
            $payload['rows'][$number] = $this->cleanRow($tab, $source);
        }
        $previous = $payload['rows'][(string) $row['_row']] ?? [];
        $payload['rows'][(string) $row['_row']] = $this->preserveExisting
            ? array_replace($row, array_filter($previous, fn ($value) => $value !== null && $value !== ''))
            : $row;
        $data = $this->preserve($record, $data);
        if ($tab === 'Aktivitas' && $record->exists && $this->preserveExisting) {
            $data['keterangan'] = \App\Support\DatasetNotes::description($record->keterangan)
                ?? $this->text($row, 'K');
        }
        $record->forceFill($data + [
            'dataset_key' => $record->dataset_key ?? sha1($tab . ':' . $row['_row']),
            'dataset_payload' => $payload,
        ])->save();
    }

    private function preserve($record, array $data): array
    {
        if (! $this->preserveExisting || ! $record->exists) {
            return $data;
        }
        foreach ($data as $field => $value) {
            if (in_array($field, ['dataset_key', 'dataset_payload', 'smartcity_contributors', 'external_contributors'], true)) {
                continue;
            }
            $existing = $record->getAttribute($field);
            if (in_array($field, ['foto', 'foto_path'], true)
                && is_string($existing) && isset($this->files[$existing])
                && $value === $this->files[$existing]) {
                continue;
            }
            if ($existing !== null && $existing !== '' && $existing !== []) {
                $data[$field] = $existing;
            }
        }

        return $data;
    }

    private function payload(string $tab, array $row): array
    {
        return ['source' => '1zfEX3oo_-S7mcTP7xB6NKw4WQDX1RvE0', 'sheet' => $tab, 'row' => $row['_row'], 'rows' => [(string) $row['_row'] => $row]];
    }

    private function catalogRecord(string $model, string $tab, array $row, string $titleField)
    {
        return $model::where('dataset_key', sha1($tab . ':' . $row['_row']))->first()
            ?? $model::whereRaw('LOWER(' . $titleField . ') = ?', [mb_strtolower($this->text($row, 'A') ?? '')])->first()
            ?? new $model;
    }

    private function cleanRow(string $tab, array $row): array
    {
        return \App\Support\DatasetNotes::cleanRow($tab, $row);
    }

    private function text(array $row, string $key): ?string
    {
        $value = trim((string) ($row[$key] ?? ''));

        return $value === '' || $value === '-' ? null : $value;
    }

    private function integer(array $row, string $key): ?int
    {
        $value = $this->text($row, $key);

        return $value !== null && is_numeric($value) ? (int) $value : null;
    }

    private function file(array $row, string $key): ?string
    {
        $value = $this->text($row, $key);
        if (isset($this->files[$value])) {
            $path = $this->files[$value];
            if (preg_match('~^dataset/files/[a-f0-9]+\.(pdf|jpg|jpeg|png|webp|docx)$~', $path)) {
                $bundled = database_path('seeders/data/assets/' . basename($path));
                if (! Storage::disk('public')->exists($path) && is_file($bundled)) {
                    $stream = fopen($bundled, 'rb');
                    try {
                        if (! Storage::disk('public')->put($path, $stream)) {
                            throw new \RuntimeException('Berkas dataset gagal disalin.');
                        }
                    } finally {
                        if (is_resource($stream)) { fclose($stream); }
                    }
                }
                if (Storage::disk('public')->exists($path)) {
                    return $path;
                }
            }
        }

        return $value && filter_var($value, FILTER_VALIDATE_URL) && in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true) ? $value : null;
    }

    private function officialEmail(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match('/@(?:[a-z0-9-]+\.)*telkomuniversity\.ac\.id$/', $email) ? $email : null;
    }

    private function nameKey(string $name): string
    {
        $name = preg_replace('/^(?:(?:prof|dr|ir)\.?\s+)+/iu', '', trim($name));
        $name = explode(',', $name)[0];

        return trim(mb_strtolower(preg_replace('/[^\pL\pM]+/u', ' ', $name)));
    }

    private function owner(array $row): ?User
    {
        $email = $this->officialEmail($row['B'] ?? null);

        return $this->roster->first(fn ($user) => $email && $user->email === $email)
            ?? $this->roster->get($this->nameKey($row['A'] ?? ''));
    }

    private function ownership(array $row, ?User $owner): array
    {
        return [
            'user_id' => $owner?->id,
            'submission_type' => $owner ? 'member' : 'non_member',
            'recommended_by' => $owner ? null : $this->text($row, 'A'),
            'status' => 'Publish',
        ];
    }

    private function contributors(array $row, array $columns): array
    {
        $text = mb_strtolower(preg_replace('/[^\pL\pM]+/u', ' ', implode(' ', array_map(fn ($key) => $row[$key] ?? '', $columns))));
        $ids = $this->roster->filter(fn ($user, $key) => $key !== '' && str_contains(' ' . $text . ' ', ' ' . $key . ' '))->pluck('id')->all();
        if ($owner = $this->owner($row)) {
            $ids[] = $owner->id;
        }

        return array_values(array_unique($ids));
    }

    private function classification(array $row, array $sdgColumns, array $pillarColumns): array
    {
        $sdgs = array_filter(array_map(fn ($key) => $this->integer($row, $key), $sdgColumns), fn ($value) => isset(config('sdg')[$value]));
        $labels = collect(config('dss.bidang_smart_city'))->map(fn ($item) => $item['label'])->all();
        $pillars = [];
        foreach ($pillarColumns as $column) {
            $key = array_search($this->text($row, $column), $labels, true);
            if ($key !== false) {
                $pillars[] = $key;
            }
        }

        return ['sdgs' => array_values(array_unique($sdgs)), 'smart_city_pillars' => array_values(array_unique($pillars))];
    }

    private function date(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return is_numeric($value)
            ? Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString()
            : Carbon::parseFromLocale($value, 'id')->toDateString();
    }
}