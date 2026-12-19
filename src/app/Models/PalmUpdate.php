<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PalmUpdate extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = ['farm_id', 'palm_id', 'author_id', 'text_en', 'text_ar', 'photo_path'];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function palm(): BelongsTo
    {
        return $this->belongsTo(Palm::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
