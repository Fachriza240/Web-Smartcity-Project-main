<?php

namespace App\Notifications;

use App\Models\AktivitasDosen;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

class ContentAddedNotification extends Notification
{
    public function __construct(private Publication|AktivitasDosen $record, private ?User $actor = null)
    {
    }

    public static function kind(Model $record): string
    {
        return $record instanceof Publication ? 'publikasi' : 'aktivitas';
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $kind = self::kind($this->record);
        return [
            'jenis' => $kind,
            'content_id' => $this->record->id,
            'judul' => $this->record->judul,
            'oleh' => $this->actor?->fullname,
            'message' => 'Anda ditambahkan sebagai ' . ($kind === 'publikasi' ? 'penulis publikasi: ' : 'anggota aktivitas: ') . $this->record->judul,
        ];
    }
}
