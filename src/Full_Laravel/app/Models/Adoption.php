<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Adoption extends Model
{
    use HasFactory;

    protected $fillable = [
        'palm_id', 'plan_id', 'adopter_id', 'visitor_name', 'visitor_email', 'visitor_phone', 'gift_for',
        'locale', 'payment_method', 'payment_status', 'amount_aed', 'confirmed_at', 'confirmed_by',
    ];

    protected $attributes = [
        'payment_status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'amount_aed' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Adoption $adoption) {
            $adoption->public_token ??= Str::random(40);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_token';
    }

    public function palm(): BelongsTo
    {
        return $this->belongsTo(Palm::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function adopter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adopter_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function harvestSignups(): HasMany
    {
        return $this->hasMany(HarvestSignup::class);
    }

    /** First name only: the certificate never shows the full name or contact. */
    public function displayName(): string
    {
        return Str::before(trim($this->gift_for ?: $this->visitor_name), ' ');
    }

    /** The harvest this adoption leads to: July of the next year. */
    public function season(): int
    {
        return (int) ($this->confirmed_at ?? $this->created_at ?? now())->year + 1;
    }
}
