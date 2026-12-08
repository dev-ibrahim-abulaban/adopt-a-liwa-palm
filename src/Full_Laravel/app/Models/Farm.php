<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Farm extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'owner_id', 'claimed_at', 'palms_reviewed_at', 'slug', 'plot_number', 'municipal_number', 'name_en', 'name_ar', 'story_en', 'story_ar', 'location', 'lat', 'lng', 'boundary', 'scanned_at', 'scan_source', 'payment_link', 'is_sample',
    ];

    protected function casts(): array
    {
        return ['is_sample' => 'boolean', 'lat' => 'float', 'lng' => 'float', 'boundary' => 'array', 'scanned_at' => 'datetime', 'claimed_at' => 'datetime', 'palms_reviewed_at' => 'datetime', 'plot_number' => 'integer'];
    }

    /** A plot found on the satellite image that no owner has claimed yet. */
    public function isUnclaimedPlot(): bool
    {
        return $this->plot_number !== null && $this->owner_id === null;
    }

    /** Palms can be adopted only on a farm with an owner (or a sample farm). */
    public function acceptsAdoptions(): bool
    {
        return ! $this->isUnclaimedPlot() && ! $this->awaitsPalmReview();
    }

    /** A claimed plot whose owner has not yet checked the satellite dots. */
    public function awaitsPalmReview(): bool
    {
        return $this->plot_number !== null && $this->owner_id !== null && $this->palms_reviewed_at === null;
    }

    /** Unclaimed plots read "Plot 12" until an owner names the farm. */
    public function displayName(): string
    {
        return $this->isUnclaimedPlot()
            ? __('site.plots.name', ['number' => $this->plot_number])
            : $this->tr('name');
    }

    public function scopeUnclaimedPlots(Builder $query): void
    {
        $query->whereNotNull('plot_number')->whereNull('owner_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function adoptions(): HasManyThrough
    {
        return $this->hasManyThrough(Adoption::class, Palm::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function palms(): HasMany
    {
        return $this->hasMany(Palm::class)->orderBy('number');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(PalmUpdate::class);
    }
}
