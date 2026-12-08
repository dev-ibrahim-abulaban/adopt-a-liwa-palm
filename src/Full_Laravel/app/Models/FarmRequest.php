<?php

namespace App\Models;

use App\Support\Satellite\WebMercator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A farm owner's request to join. The super admin approves or rejects it. */
class FarmRequest extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $fillable = ['user_id', 'name', 'email', 'phone', 'password', 'farm_name', 'area', 'plot_id', 'boundary', 'note', 'proof_path', 'proof_name', 'status', 'reject_reason', 'farm_id', 'reviewed_by', 'reviewed_at'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['boundary' => 'array', 'password' => 'hashed', 'reviewed_at' => 'datetime'];
    }

    /** The account that sent the claim (requests from the old sign-up form have none). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /** The plot the owner picked on the map, if they did not draw their farm. */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Farm::class, 'plot_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function areaM2(): float
    {
        return WebMercator::area($this->boundary ?? []);
    }

    /** @return array{0: float, 1: float} */
    public function centre(): array
    {
        $b = $this->boundary ?? [[0, 0]];

        return [array_sum(array_column($b, 0)) / count($b), array_sum(array_column($b, 1)) / count($b)];
    }
}
