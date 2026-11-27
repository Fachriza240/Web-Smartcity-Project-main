<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\ContentParticipants;

trait HasContentParticipants
{
    public function participantDosen()
    {
        return User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)
            ->whereIn('id', ContentParticipants::recipientIds($this));
    }
}
