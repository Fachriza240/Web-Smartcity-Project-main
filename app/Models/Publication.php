<?php

namespace App\Models;

use App\Models\Concerns\MatchesPersonList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Publication extends Model
{
    use MatchesPersonList;

    protected string $personListColumn = 'penulis';
    use \App\Models\Concerns\HasContentParticipants;

    public const CATEGORY_JOURNAL = 'Jurnal';
    public const CATEGORY_CONFERENCE = 'Conference';
    public const CATEGORY_BOOK = 'Buku';
    public const CATEGORY_PATENT = 'Paten';
    public const CATEGORY_REPORT = 'Laporan Penelitian';

    public const STATUS_DRAFT = 'Draft';
    public const STATUS_PUBLISH = 'Publish';

    protected $casts = [
        'dataset_payload' => 'array',
        'smartcity_contributors' => 'array',
        'sdgs' => 'array',
        'smart_city_pillars' => 'array',
    ];

    protected $fillable = [
        'smartcity_contributors',
        'external_contributors',
        'sdgs',
        'smart_city_pillars',
        'user_id',
        'recommended_by',
        'submission_type',
        'judul',
        'penulis',
        'tahun',
        'abstrak',
        'kategori',
        'penerbit',
        'doi',
        'pdf_path',
        'thumbnail_path',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (Publication $publication) {
            if ($publication->submission_type === 'member') {
                $publication->status = self::STATUS_PUBLISH;
            }
        });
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

    public static function submissionTypes(): array
    {
        return ['member', 'non_member'];
    }

    public static function categories(): array
    {
        return [
            self::CATEGORY_JOURNAL,
            self::CATEGORY_CONFERENCE,
            self::CATEGORY_BOOK,
            self::CATEGORY_PATENT,
            self::CATEGORY_REPORT,
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_PUBLISH,
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISH);
    }
}