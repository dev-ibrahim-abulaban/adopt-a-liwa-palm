<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestSignup extends Model
{
    use HasFactory;

    protected $fillable = ['adoption_id', 'name', 'email', 'phone', 'guests'];

    public function adoption(): BelongsTo
    {
        return $this->belongsTo(Adoption::class);
    }
}
