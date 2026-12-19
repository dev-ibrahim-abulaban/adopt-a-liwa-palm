<?php

namespace App\Models;

use App\Enums\PalmStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message between a farm owner and an adopter, about that farm's palms. */
class Message extends Model
{
    public const KIND_TEXT = 'text';

    public const KIND_STATUS = 'status';

    protected $fillable = ['farm_id', 'adopter_id', 'sender_id', 'palm_id', 'kind', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function adopter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adopter_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function palm(): BelongsTo
    {
        return $this->belongsTo(Palm::class);
    }

    /** "Palm 12 · Khalas is now: Harvest time", in the reader's language. */
    public function statusText(): string
    {
        $status = PalmStatus::tryFrom($this->body);

        return __('site.dash.status_changed', [
            'palm' => $this->palm?->label() ?? '',
            'status' => $status?->getLabel() ?? $this->body,
        ]);
    }

    /** @return array<string, mixed> */
    public function toChat(User $viewer): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'body' => $this->kind === self::KIND_STATUS ? $this->statusText() : $this->body,
            'status' => $this->kind === self::KIND_STATUS ? $this->body : null,
            'mine' => $this->sender_id === $viewer->id,
            'time' => $this->created_at->format('H:i'),
            'day' => $this->created_at->isToday() ? __('site.dash.today') : $this->created_at->translatedFormat('j M'),
        ];
    }
}
