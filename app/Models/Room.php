<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Room extends Model
{
    protected $fillable = ['user_id', 'name', 'deck'];

    protected function casts(): array
    {
        return ['deck' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(function (Room $room) {
            $room->token ??= Str::lower(Str::random(10));
        });

        static::created(function (Room $room) {
            $room->rounds()->create(['deck' => $room->deck]);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    /** @return list<array{id: int, from: int, to: int|null, type: string}> Envios que as telas ainda devem animar. */
    public function recentReactions(): array
    {
        return $this->reactions()
            ->where('created_at', '>=', now()->subSeconds(config('planning.reaction_window')))
            ->orderBy('id')
            ->get()
            ->map(fn (Reaction $r) => ['id' => $r->id, 'from' => $r->participant_id, 'to' => $r->target_id, 'type' => $r->type])
            ->all();
    }

    public function currentRound(): HasOne
    {
        return $this->hasOne(Round::class)->latestOfMany();
    }

    public function getPlayUrlAttribute(): string
    {
        return route('play', $this->token);
    }
}
