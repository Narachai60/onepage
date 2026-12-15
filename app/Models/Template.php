<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Template extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'general' => 'ประกาศทั่วไป',
        'event' => 'กิจกรรม/อบรม',
        'service_hours' => 'ตารางเวลาให้บริการ',
        'health_tip' => 'ความรู้สุขภาพ',
        'urgent' => 'ประกาศเร่งด่วน',
    ];

    public const ASPECT_RATIOS = [
        '1:1' => ['width' => 1080, 'height' => 1080],
        '4:5' => ['width' => 1080, 'height' => 1350],
        'A4' => ['width' => 1240, 'height' => 1754],
        '16:9' => ['width' => 1920, 'height' => 1080],
    ];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'aspect_ratio',
        'width',
        'height',
        'layout_config',
        'thumbnail_path',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['thumbnail_url'];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'is_active' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (! $this->thumbnail_path) {
            return null;
        }

        if (str_starts_with($this->thumbnail_path, 'http://') || str_starts_with($this->thumbnail_path, 'https://')) {
            return $this->thumbnail_path;
        }

        return Storage::disk('public')->url($this->thumbnail_path);
    }
}
