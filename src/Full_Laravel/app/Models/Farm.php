<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Farm extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'owner_id', 'slug', 'name_en', 'name_ar', 'story_en', 'story_ar', 'location', 'lat', 'lng', 'boundary', 'scanned_at', 'scan_source', 'payment_link', 'is_sample',
    ];

    protected function casts(): array
    {
        return ['is_sample' => 'boolean', 'lat' => 'float', 'lng' => 'float', 'boundary' => 'array', 'scanned_at' => 'datetime'];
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
