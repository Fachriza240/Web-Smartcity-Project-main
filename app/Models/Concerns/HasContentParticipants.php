<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\ContentParticipants;

trait HasContentParticipants
{
    public static function bootHasContentParticipants(): void
    {
        static::saving(function ($record) {
            if (! property_exists($record, 'personListColumn')) {
                return; 
            }
            $column = $record->personListColumn;
            $record->$column = ContentParticipants::combine(
                $record->$column,
                $record->participantNames()->all(),
                $record->external_contributors,
                $column === 'penulis' ? 255 : 2000
            );
        });
    }

    public function participantDosen()
    {
        return User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)
            ->whereIn('id', ContentParticipants::recipientIds($this));
    }

    public function participantNames(?\Illuminate\Support\Collection $dosens = null): \Illuminate\Support\Collection
    {
        $names = $dosens === null
            ? $this->participantDosen()->pluck('fullname')
            : $dosens->whereIn('id', ContentParticipants::recipientIds($this))->pluck('fullname');
        $payload = $this->dataset_payload ?? [];
        $previous = collect($payload['previous_contributors'] ?? [])->pluck('fullname');

        return $names->concat($previous)->push($payload['previous_owner']['fullname'] ?? null)
            ->filter()->unique()->values();
    }
}