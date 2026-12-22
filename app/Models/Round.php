<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Round extends Model
{
    public const VOTING = 'voting';

    public const REVEALED = 'revealed';

    protected $fillable = ['room_id', 'title', 'status', 'deck', 'revealed_at'];

    protected function casts(): array
    {
        return ['revealed_at' => 'datetime', 'deck' => 'array'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function isRevealed(): bool
    {
        return $this->status === self::REVEALED;
    }

    /** @return list<string> Cartas desta rodada. */
    public function cards(): array
    {
        return $this->deck ?? config('planning.deck');
    }

    /**
     * Monta os assentos da mesa. O valor do voto só sai daqui depois de revelado,
     * assim nunca vaza para o navegador de quem ainda está votando.
     *
     * @param  Collection<int, Participant>  $participants
     * @return Collection<int, array<string, mixed>>
     */
    public function seats(Collection $participants): Collection
    {
        $votes = $this->votes->keyBy('participant_id');

        return $participants->values()->map(function (Participant $p) use ($votes) {
            $vote = $votes->get($p->id);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'gender' => $p->gender,
                'online' => $p->isOnline(),
                'voted' => $vote !== null,
                'value' => $this->isRevealed() ? $vote?->value : null,
            ];
        });
    }

    /**
     * Estatísticas dos votos numéricos ("?" e "☕" ficam de fora).
     * Retorna null se não houver nenhum voto numérico.
     *
     * @return array{min: int|float, max: int|float, average: float, suggestion: string, count: int}|null
     */
    public function stats(): ?array
    {
        $numeric = $this->votes->filter(fn (Vote $v) => is_numeric($v->value));

        if ($numeric->isEmpty()) {
            return null;
        }

        $values = $numeric->map(fn (Vote $v) => (float) $v->value);
        $average = round($values->avg(), 1);

        // Carta mais próxima da média; em caso de empate, a maior (postura conservadora).
        $suggestion = collect($this->cards())
            ->filter(fn ($c) => is_numeric($c))
            ->sort(fn ($a, $b) => [abs($a - $average), -$a] <=> [abs($b - $average), -$b])
            ->first();

        return [
            'min' => $this->tidy($values->min()),
            'max' => $this->tidy($values->max()),
            'average' => $average,
            'suggestion' => (string) $suggestion,
            'count' => $values->count(),
        ];
    }

    private function tidy(float $n): int|float
    {
        return $n == floor($n) ? (int) $n : $n;
    }
}
