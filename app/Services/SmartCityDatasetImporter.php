<?php

namespace App\Services;

use App\Models\AktivitasDosen;
use App\Models\Hki;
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

    public function import(array $sheets): array
    {
        return DB::transaction(function () use ($sheets) {
            $manifest = database_path('seeders/data/dataset_files.json');
            $this->files = is_file($manifest) ? json_decode(file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR) : [];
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
                }
                $nip = $this->text($row, 'I');
                $nip = $nip ? preg_replace('/\.0$/', '', $nip) : null;
                $nip = $nip && preg_match('/^[0-9]{4,30}$/', $nip) ? $nip : null;
                $payload = $this->payload('Dosen', $row);
                $payload['rows'] = $group->keyBy('_row')->all();
                $user->forceFill([
                    'dataset_key' => $key,
                    'dataset_payload' => $payload,
                    'fullname' => $this->text($row, 'A'),
                    'prodi' => $this->text($row, 'C'),
                    'fakultas' => $this->text($row, 'D'),
                    'bidang_penelitian' => $this->text($row, 'E'),
                    'bio' => $this->text($row, 'F'),
                    'foto' => $this->file($row, 'G'),
                    'nip' => $nip,
                ] + \App\Support\DosenProfile::source($row))->save();
                $this->roster->put($this->nameKey($row['A']), $user);
            }
            $counts['Dosen'] = $this->roster->count();

            foreach ($sheets['Publikasi'] ?? [] as $row) {
                $owner = $this->owner($row);
                $members = \App\Support\ContentParticipants::source($this->text($row, 'R') ?? '', $this->roster);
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
                $members = \App\Support\HkiParticipants::source($this->text($row, 'O') ?? '', $this->roster);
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
                    'urutan' => $this->integer($row, 'K'),
                    'status' => 'Publish',
                ]);
            }
            foreach (['Publikasi' => Publication::class, 'HKI' => Hki::class, 'Aktivitas' => AktivitasDosen::class, 'Tim' => Team::class] as $tab => $model) {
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
        $payload = $record->dataset_payload ?? $this->payload($tab, $row);
        $payload['rows'][(string) $row['_row']] = $row;
        $record->forceFill($data + [
            'dataset_key' => $record->dataset_key ?? sha1($tab . ':' . $row['_row']),
            'dataset_payload' => $payload,
        ])->save();
    }

    private function payload(string $tab, array $row): array
    {
        return ['source' => '1zfEX3oo_-S7mcTP7xB6NKw4WQDX1RvE0', 'sheet' => $tab, 'row' => $row['_row'], 'rows' => [(string) $row['_row'] => $row]];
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
        if (isset($this->files[$value]) && Storage::disk('public')->exists($this->files[$value])) {
            return $this->files[$value];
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
