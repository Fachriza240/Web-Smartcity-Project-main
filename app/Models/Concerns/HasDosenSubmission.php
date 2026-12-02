<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait HasDosenSubmission
{
    public static function bootHasDosenSubmission(): void
    {
        static::saving(function ($record) {
            if (! $record->requires_admin_approval) {
                return;
            }
            if (Auth::user()?->role !== 'admin') {
                $record->status = 'Draft';
            }
            if ($record->status === 'Publish') {
                $record->approved_by = Auth::id();
                $record->approved_at = now();
            } else {
                $record->approved_by = null;
                $record->approved_at = null;
            }
        });
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
