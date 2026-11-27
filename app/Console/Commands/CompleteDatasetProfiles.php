<?php

namespace App\Console\Commands;

use App\Models\Hki;
use App\Models\User;
use App\Services\DssHitungService;
use App\Services\HkiNotifier;
use App\Support\DosenProfile;
use App\Support\HkiParticipants;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompleteDatasetProfiles extends Command
{
    protected $signature = 'smartcity:complete-profiles';
    protected $description = 'Pindahkan profil dan anggota konten impor ke kolom yang dapat diedit';

    public function handle(): int
    {
        DB::transaction(function () {
            $users = User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)->get();
            foreach ($users as $user) {
                if (($user->dataset_payload['sheet'] ?? null) !== 'Dosen') {
                    continue;
                }
                $rows = collect($user->dataset_payload['rows'])->map(fn ($row) => array_filter($row, fn ($value) => $value !== null && $value !== ''))->all();
                $source = DosenProfile::source(array_replace(...array_values($rows)));
                $user->fill(array_filter($source, fn ($value, $field) => $user->$field === null, ARRAY_FILTER_USE_BOTH))->save();
            }
            foreach (Hki::whereNotNull('dataset_key')->get() as $hki) {
                $names = collect($hki->dataset_payload['rows'] ?? [])->pluck('O')->filter()->implode(', ');
                $members = HkiParticipants::source($names, $users);
                if ($hki->external_contributors === null) {
                    $hki->fill([
                        'smartcity_contributors' => array_values(array_unique(array_merge($hki->smartcity_contributors ?? [], $members['ids']))),
                        'external_contributors' => $members['external'],
                    ])->save();
                }
                app(HkiNotifier::class)->sync($hki);
            }
            foreach ([\App\Models\Publication::class => 'R', \App\Models\AktivitasDosen::class => 'Q'] as $model => $column) {
                foreach ($model::whereNotNull('dataset_key')->get() as $record) {
                    if ($record->external_contributors === null) {
                        $names = collect($record->dataset_payload['rows'] ?? [])->pluck($column)->filter()->implode(', ');
                        $members = \App\Support\ContentParticipants::source($names, $users);
                        $record->fill([
                            'smartcity_contributors' => array_values(array_unique(array_merge(\App\Support\ContentParticipants::recipientIds($record), $members['ids']))),
                            'external_contributors' => $members['external'],
                        ])->save();
                    }
                    app(\App\Services\ContentNotifier::class)->sync($record);
                }
            }
            app(DssHitungService::class)->hitungSemua();
        });
        $this->info('Profil dan anggota HKI, publikasi, serta aktivitas diperbarui; notifikasi disinkronkan dan DSS dihitung ulang.');
        return self::SUCCESS;
    }
}
