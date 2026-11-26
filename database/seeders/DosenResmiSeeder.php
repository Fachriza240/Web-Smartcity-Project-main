<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class DosenResmiSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(__DIR__ . '/data/dosen_resmi.json'), true, 512, JSON_THROW_ON_ERROR);
        Validator::make(['rows' => $rows], [
            'rows' => ['required', 'array'],
            'rows.*.fullname' => ['required', 'string', 'max:100'],
            'rows.*.email' => ['required', 'email:rfc', 'distinct', 'regex:/@(?:[a-z0-9-]+\.)*telkomuniversity\.ac\.id$/i'],
            'rows.*.nip' => ['nullable', 'regex:/^[0-9]{4,30}$/', 'distinct'],
            'rows.*.prodi' => ['nullable', 'string', 'max:100'],
            'rows.*.fakultas' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $created = 0;
        $enrolled = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, &$created, &$enrolled, &$skipped) {
            foreach ($rows as $row) {
                $user = User::query()->where(User::emailCredential($row['email']))->lockForUpdate()->first();
                if ($user && $user->role !== 'dosen') {
                    throw new RuntimeException('Email dataset sudah dipakai role lain. Pembuatan akun dibatalkan.');
                }
                if ($user?->skip_login_confirmation) {
                    $skipped++;
                    continue;
                }
                if ($row['nip'] && User::where('nip', $row['nip'])->when($user, fn ($q) => $q->where('id', '!=', $user->id))->exists()) {
                    throw new RuntimeException('NIP dataset sudah dipakai akun lain. Pembuatan akun dibatalkan.');
                }

                $isNew = ! $user;
                $user ??= new User;
                unset($row['source_row']);
                $user->forceFill($row + [
                    'role' => 'dosen',
                    'password' => 'Aa123456!!',
                    'registration_status' => User::STATUS_APPROVED,
                    'rejection_reason' => null,
                    'is_active' => true,
                    'locked_until' => null,
                    'last_login_at' => now(),
                    'skip_login_confirmation' => true,
                ])->save();
                $isNew ? $created++ : $enrolled++;
            }
        });

        $this->command?->info("Akun dosen resmi: {$created} baru, {$enrolled} diaktifkan, {$skipped} sudah tersedia.");
    }
}
