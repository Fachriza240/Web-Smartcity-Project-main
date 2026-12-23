<?php

namespace App\Console\Commands;

use App\Models\Hki;
use App\Models\Publication;
use App\Models\User;
use App\Services\DssHitungService;
use App\Services\SmartCityDatasetImporter;
use Database\Seeders\AkunSeeder;
use Database\Seeders\DssDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportSmartCityDataset extends Command
{
    protected $signature = 'smartcity:import-dataset {--apply} {--cleanup-demo} {--replace-existing : Izinkan penggantian kolom yang sudah terisi}';
    protected $description = 'Impor snapshot spreadsheet CoE Smart City';

    public function handle(SmartCityDatasetImporter $importer): int
    {
        $sheets = json_decode(File::get(database_path('seeders/data/smartcity_dataset.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($sheets as $name => $rows) {
            $this->line($name . ': ' . count($rows) . ' baris sumber.');
        }
        if (! $this->option('apply')) {
            $this->info('Pratinjau selesai. Gunakan --apply untuk menyimpan, --cleanup-demo untuk membersihkan contoh.');
            return self::SUCCESS;
        }
        $this->backup();
        $counts = DB::transaction(function () use ($importer, $sheets) {
            $counts = $importer->import($sheets, preserveExisting: ! $this->option('replace-existing'));
            if ($this->option('cleanup-demo')) {
                $this->cleanupDemo();
            }
            app(DssHitungService::class)->hitungSemua();
            return $counts;
        });
        foreach ($counts as $name => $count) {
            $this->info("{$name}: {$count} data tersimpan.");
        }
        return self::SUCCESS;
    }

    private function cleanupDemo(): void
    {
        $seedSource = File::get(database_path('seeders/KontenSeeder.php'));
        preg_match_all("/'judul' => '([^']+)'/", $seedSource, $titles);
        preg_match_all("/'nama' => '([^']+)'/", $seedSource, $people);
        foreach ([
            \App\Models\Project::class => ['thumbnail_path', 'projects/thumbnails/', '.svg'],
            \App\Models\Program::class => ['thumbnail_path', 'programs/thumbnails/', '.svg'],
            \App\Models\News::class => ['thumbnail_path', 'news/thumbnails/', '.svg'],
            \App\Models\Partner::class => ['logo_path', 'partners/logos/', '.svg'],
            Publication::class => ['pdf_path', 'publications/pdf/', '.pdf'],
        ] as $model => [$field, $prefix, $extension]) {
            $paths = collect(array_merge($titles[1], $people[1]))->map(fn ($name) => $prefix . 'contoh-' . \Illuminate\Support\Str::slug($name) . $extension);
            $query = $model::whereIn($field, $paths);
            if ($model === Publication::class) {
                $query->whereNull('dataset_key');
            }
            $query->delete();
        }
        preg_match_all("/\['nama' => '([^']+)', 'jabatan' => '([^']+)', 'bidang' => '([^']+)', 'tipe' => Team::(TIPE_[A-Z]+), 'status' => Team::(STATUS_[A-Z]+), 'email' => (null|'[^']+')\]/", $seedSource, $teams, PREG_SET_ORDER);
        foreach ($teams as $team) {
            \App\Models\Team::whereNull('dataset_key')->where([
                'nama' => $team[1], 'jabatan' => $team[2], 'bidang' => $team[3],
                'tipe' => constant(\App\Models\Team::class . '::' . $team[4]),
                'status' => constant(\App\Models\Team::class . '::' . $team[5]),
                'email' => $team[6] === 'null' ? null : trim($team[6], "'"),
            ])->delete();
        }
        preg_match_all("/'nomor' => '([^']+)'/", $seedSource, $matches);
        Hki::whereNull('dataset_key')->whereIn('nomor_sertifikat', $matches[1])->delete();
        DssDemoSeeder::bersihkan();
        $emails = collect(AkunSeeder::akun())->filter(fn ($item) => ($item['role'] ?? 'dosen') === 'dosen')->pluck('email');
        User::whereNull('dataset_key')->where('role', 'dosen')->whereIn('email', $emails)->delete();
        $statSource = File::get(database_path('seeders/StatistikProyekSeeder.php'));
        preg_match_all("/^\s+'([^']+)',/m", $statSource, $names);
        \App\Models\StatistikProyek::whereIn('nama', $names[1])->delete();
    }

    private function backup(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        $folder = storage_path('app/private/backups');
        File::ensureDirectoryExists($folder);
        $path = $folder . '/before-dataset-' . now()->format('Ymd-His') . '.sql';
        $handle = fopen($path, 'xb');
        if (! $handle) {
            throw new \RuntimeException('Backup database gagal dibuat.');
        }
        try {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            foreach (DB::select('SHOW TABLES') as $entry) {
                $name = array_values((array) $entry)[0];
                $table = chr(96) . str_replace(chr(96), chr(96) . chr(96), $name) . chr(96);
                $schema = array_values((array) DB::selectOne("SHOW CREATE TABLE {$table}"))[1];
                fwrite($handle, "DROP TABLE IF EXISTS {$table};\n{$schema};\n");
                foreach (DB::table($name)->cursor() as $row) {
                    $values = array_map(fn ($value) => $value === null ? 'NULL' : DB::connection()->getPdo()->quote((string) $value), (array) $row);
                    fwrite($handle, "INSERT INTO {$table} VALUES (" . implode(',', $values) . ");\n");
                }
            }
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
        $this->info('Backup database disimpan di ' . $path);
    }
}
