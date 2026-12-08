<?php

namespace App\Models;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Palm extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'farm_id', 'slug', 'code', 'number', 'variety_en', 'variety_ar', 'story_en', 'story_ar',
        'age_years', 'photo_path', 'keeper_name', 'lat', 'lng', 'crown_m', 'detected_at', 'status', 'source', 'hidden_at',
    ];

    protected $attributes = [
        'status' => 'available',
    ];

    protected function casts(): array
    {
        return ['status' => PalmStatus::class, 'lat' => 'float', 'lng' => 'float', 'crown_m' => 'float', 'detected_at' => 'datetime', 'hidden_at' => 'datetime'];
    }

    /** A dot the owner marked as not a palm is kept (so a rescan does not bring it back) but never shown. */
    protected static function booted(): void
    {
        static::addGlobalScope('shown', fn (Builder $query) => $query->whereNull('palms.hidden_at'));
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

    /** The adoption that holds the palm now: pending or confirmed. */
    public function activeAdoption(): HasOne
    {
        return $this->hasOne(Adoption::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('payment_status', '!=', PaymentStatus::Cancelled),
        );
    }

    public function updates(): HasMany
    {
        return $this->hasMany(PalmUpdate::class)->latest();
    }

    public function isAvailable(): bool
    {
        return $this->status === PalmStatus::Available;
    }

    /**
     * The statuses the owner can choose now. Reserved and adopted follow the
     * adoption (request, payment, cancel), so the owner can only move a paid
     * palm between adopted and harvest time, or a free one between available
     * and harvest time.
     *
     * @return list<PalmStatus>
     */
    public function allowedStatuses(): array
    {
        $adoption = $this->activeAdoption;

        return match (true) {
            $adoption?->payment_status === PaymentStatus::Pending => [PalmStatus::Reserved],
            $adoption?->payment_status === PaymentStatus::Confirmed => [PalmStatus::Adopted, PalmStatus::Harvest],
            default => [PalmStatus::Available, PalmStatus::Harvest],
        };
    }

    public function label(): string
    {
        return __('site.palm.palm').' '.$this->number.' · '.$this->tr('variety');
    }
}
