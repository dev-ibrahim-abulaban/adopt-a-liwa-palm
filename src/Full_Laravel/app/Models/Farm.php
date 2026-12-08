<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Farm extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'slug', 'name_en', 'name_ar', 'story_en', 'story_ar', 'location', 'payment_link', 'is_sample',
    ];

    protected function casts(): array
    {
        return ['is_sample' => 'boolean'];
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
