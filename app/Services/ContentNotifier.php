<?php

namespace App\Services;

use App\Models\AktivitasDosen;
use App\Models\Publication;
use App\Models\User;
use App\Notifications\ContentAddedNotification;
use App\Support\ContentParticipants;
use Illuminate\Notifications\DatabaseNotification;

class ContentNotifier
{
    public function sync(Publication|AktivitasDosen $record, ?User $actor = null, array $previous = []): void
    {
        $currentIds = ContentParticipants::recipientIds($record);
        $previousIds = $previous ? ContentParticipants::recipientIds($record, $previous) : [];
        $this->notificationsOf($record)->whereNotIn('notifiable_id', $currentIds)->delete();
        $existing = $this->notificationsOf($record)->get();
        foreach ($existing as $notification) {
            $data = $notification->data;
            if (($data['judul'] ?? null) !== $record->judul) {
                $fresh = (new ContentAddedNotification($record, $actor))->toArray($record);
                $notification->forceFill(['data' => array_replace($data, ['judul' => $fresh['judul'], 'message' => $fresh['message']])])->save();
            }
        }
        $already = $existing->pluck('notifiable_id')->map(fn ($id) => (int) $id)->all();
        $newIds = array_diff($currentIds, $previousIds, $already, [$actor?->id]);
        User::whereIn('id', $newIds)->where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)
            ->get()->each(fn ($user) => $user->notify(new ContentAddedNotification($record, $actor)));
    }

    public function forget(Publication|AktivitasDosen $record): void
    {
        $this->notificationsOf($record)->delete();
    }

    private function notificationsOf(Publication|AktivitasDosen $record)
    {
        return DatabaseNotification::where('type', ContentAddedNotification::class)
            ->where('notifiable_type', (new User)->getMorphClass())
            ->where('data->jenis', ContentAddedNotification::kind($record))
            ->where('data->content_id', $record->id);
    }
}
