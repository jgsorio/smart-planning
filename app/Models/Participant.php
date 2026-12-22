<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Participant extends Model
{
    public const GENDERS = ['male', 'female'];

    protected $fillable = ['room_id', 'name', 'gender', 'last_seen_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Participant $p) {
            $p->token ??= Str::random(48);
            $p->last_seen_at ??= now();
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at?->gt(now()->subSeconds(config('planning.offline_after'))) ?? false;
    }
}
