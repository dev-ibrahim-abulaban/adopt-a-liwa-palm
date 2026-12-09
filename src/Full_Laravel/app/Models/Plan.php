<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plan extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'farm_id', 'name_en', 'name_ar', 'description_en', 'description_ar', 'price_aed', 'dates_kg', 'active',
    ];

    protected function casts(): array
    {
        return [
            'price_aed' => 'decimal:2',
            'dates_kg' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
