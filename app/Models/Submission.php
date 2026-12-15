<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Submission extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_PARTIAL_FAILED = 'partial_failed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'tracking_code',
        'template_id',
        'title',
        'subtitle',
        'body_text',
        'caption',
        'aspect_ratio',
        'rendered_image_path',
        'canvas_json',
        'requester_name',
        'requester_department',
        'requester_contact',
        'publish_to_facebook',
        'publish_to_website',
        'status',
        'reject_reason',
        'reviewed_by',
        'reviewed_at',
        'published_at',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'publish_to_facebook' => 'boolean',
            'publish_to_website' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function publishLogs(): HasMany
    {
        return $this->hasMany(PublishLog::class)->orderByDesc('attempted_at');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->rendered_image_path) {
            return null;
        }

        if (str_starts_with($this->rendered_image_path, 'http://') || str_starts_with($this->rendered_image_path, 'https://')) {
            return $this->rendered_image_path;
        }

        return Storage::disk('public')->url($this->rendered_image_path);
    }

    public static function generateTrackingCode(): string
    {
        $year = now()->format('Y');
        $prefix = "OP-{$year}-";

        $latest = static::query()
            ->where('tracking_code', 'like', $prefix . '%')
            ->orderByDesc('tracking_code')
            ->value('tracking_code');

        $nextNumber = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $lastNum = (int) end($parts);
            $nextNumber = $lastNum + 1;
        }

        do {
            $code = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = static::query()->where('tracking_code', $code)->exists();
            $nextNumber++;
        } while ($exists);

        return $code;
    }
}
