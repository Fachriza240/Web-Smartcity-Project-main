<?php

namespace App\Services;

use App\Models\AktivitasDosen;
use App\Models\Hki;
use App\Models\LoginConfirmation;
use App\Models\Publication;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\ContentParticipants;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DosenAccountService
{
    public function revokeAuthentication(User $user, ?string $previousEmail = null): void
    {
        LoginConfirmation::cancelPendingFor($user);
        TrustedDevice::forgetFor($user);
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        $emails = array_filter(array_map(fn ($email) => mb_strtolower((string) $email), [$previousEmail, $user->email]));
        if ($emails) {
            DB::table('password_reset_tokens')->whereIn(DB::raw('LOWER(email)'), $emails)->delete();
        }
        $user->forceFill(['remember_token'=>Str::random(60)])->save();
    }

    public function detachAccount(User $user): void
    {
        $this->revokeAuthentication($user);
        foreach ([Publication::class, Hki::class, AktivitasDosen::class] as $model) {
            $query = $model === AktivitasDosen::class ? $model::milik($user) : $model::forDosen($user);
            foreach ($query->lockForUpdate()->get() as $record) {
                $ids = ContentParticipants::recipientIds($record);
                $record->forceFill(['smartcity_contributors'=>array_values(array_filter($ids, fn ($id) => $id !== (int) $user->id))]);
                $payload = $record->dataset_payload ?? [];
                $payload['previous_contributors'][(string) $user->id] = ['id'=>$user->id, 'fullname'=>$user->fullname];
                if ((int) $record->user_id === (int) $user->id) {
                    $payload['previous_owner'] = ['id'=>$user->id, 'fullname'=>$user->fullname];
                    $record->forceFill(['user_id'=>null]);
                }
                $record->forceFill(['dataset_payload'=>$payload]);
                $record->save();
            }
        }
        $user->notifications()->delete();
    }
}
