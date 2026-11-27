<?php

namespace App\Models;

use App\Models\Concerns\MatchesPersonList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Hki extends Model
{
    use MatchesPersonList;
    use \App\Models\Concerns\HasContentParticipants;

    protected string $personListColumn = 'pencipta';
    public const STATUS_DRAFT   = 'Draft';
    public const STATUS_PUBLISH = 'Publish';

    public const JENIS = [
        'Hak Cipta',
        'Paten',
        'Paten Sederhana',
        'Merek',
        'Desain Industri',
        'Desain Tata Letak Sirkuit Terpadu',
        'Rahasia Dagang',
        'Varietas Tanaman',
    ];

    protected $fillable = [
        'smartcity_contributors',
        'external_contributors',
        'sdgs',
        'smart_city_pillars',
        'nomor_sertifikat',
        'tgl_terbit',
        'judul_sertifikat',
        'jenis_sertifikat',
        'pencipta',
        'user_id',
        'recommended_by',
        'submission_type',
        'file_sertifikat',
        'status',
    ];

    protected $casts = [
        'dataset_payload' => 'array',
        'smartcity_contributors' => 'array',
        'sdgs' => 'array',
        'smart_city_pillars' => 'array',
        'tgl_terbit' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (Hki $hki) {
            if ($hki->submission_type === 'member') {
                $hki->status = self::STATUS_PUBLISH;
            }
        });
    }

    public function participantDosen()
    {
        return User::where('role', 'dosen')->where('registration_status', User::STATUS_APPROVED)
            ->where(fn ($query) => $query->whereIn('id', $this->smartcity_contributors ?? [])->orWhere('id', $this->user_id));
    }

    public function recommender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getRecommenderNameAttribute(): string
    {
        if ($this->submission_type === 'member' && $this->recommender) {
            return $this->recommender->fullname;
        }
        return $this->recommended_by ?? $this->dataset_payload['previous_owner']['fullname'] ?? '-';
    }

    public static function statuses(): array
    {
        return [self::STATUS_DRAFT, self::STATUS_PUBLISH];
    }

    public static function submissionTypes(): array
    {
        return ['member', 'non_member'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISH);
    }
}
