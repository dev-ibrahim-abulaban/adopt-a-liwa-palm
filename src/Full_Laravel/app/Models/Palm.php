<?php

namespace App\Models;

use App\Enums\PalmStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Palm extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'farm_id', 'slug', 'number', 'variety_en', 'variety_ar', 'story_en', 'story_ar',
        'age_years', 'photo_path', 'keeper_name', 'status',
    ];

    protected $attributes = [
        'status' => 'available',
    ];

    protected function casts(): array
    {
        return ['status' => PalmStatus::class];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function adoptions(): HasMany
    {
        return $this->hasMany(Adoption::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(PalmUpdate::class)->latest();
    }

    public function isAvailable(): bool
    {
        return $this->status === PalmStatus::Available;
    }

    public function label(): string
    {
        return __('site.palm.palm').' '.$this->number.' · '.$this->tr('variety');
    }
}
