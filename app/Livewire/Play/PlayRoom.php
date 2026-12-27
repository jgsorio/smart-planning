<?php

namespace App\Livewire\Play;

use App\Models\Participant;
use App\Models\Room;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::play')]
#[Title('Planning Poker')]
class PlayRoom extends Component
{
    public Room $room;

    public string $name = '';

    public string $gender = 'male';

    public function mount(Room $room): void
    {
        $this->room = $room;
    }

    /** Participante criado/removido nesta requisição (o cookie só chega na próxima). */
    private ?Participant $current = null;

    private bool $currentSet = false;

    private function cookieName(): string
    {
        return 'sp_'.$this->room->id;
    }

    /** Quem está sentado: identificado por cookie, sem login. */
    private function me(): ?Participant
    {
        if ($this->currentSet) {
            return $this->current;
        }

        $token = request()->cookie($this->cookieName());

        return $token ? $this->room->participants()->where('token', $token)->first() : null;
    }

    public function join(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'gender' => ['required', 'in:'.implode(',', Participant::GENDERS)],
        ], [], ['name' => 'nome']);

        $participant = $this->room->participants()->create([
            'name' => trim($data['name']),
            'gender' => $data['gender'],
        ]);

        Cookie::queue($this->cookieName(), $participant->token, config('planning.cookie_minutes'));

        $this->current = $participant;
        $this->currentSet = true;
    }

    public function leave(): void
    {
        $this->me()?->delete();
        Cookie::queue(Cookie::forget($this->cookieName()));

        $this->current = null;
        $this->currentSet = true;
    }

    public function vote(string $value): void
    {
        $me = $this->me();
        $round = $this->room->rounds()->latest('id')->first();

        if (! $me || ! $round || $round->isRevealed() || ! in_array($value, $round->cards(), true)) {
            return;
        }

        $existing = $round->votes()->where('participant_id', $me->id)->first();

        // Clicar de novo na carta escolhida recolhe o voto.
        if ($existing?->value === $value) {
            $existing->delete();

            return;
        }

        $round->votes()->updateOrCreate(['participant_id' => $me->id], ['value' => $value]);
    }

    /** Sem $targetId é uma reação do próprio personagem; com ele, um arremesso em um colega. */
    public function react(string $type, ?int $targetId = null): void
    {
        // A tela de quem envia já animou; não precisa redesenhar a mesa.
        $this->skipRender();

        $me = $this->me();

        if (! $me || ! array_key_exists($type, config($targetId === null ? 'planning.emotes' : 'planning.throws'))) {
            return;
        }

        if ($targetId !== null && ($targetId === $me->id || $this->room->participants()->whereKey($targetId)->doesntExist())) {
            return;
        }

        RateLimiter::attempt('react:'.$me->id, 1, function () use ($me, $type, $targetId) {
            $this->room->reactions()->where('created_at', '<', now()->subMinute())->delete();
            $this->room->reactions()->create(['participant_id' => $me->id, 'target_id' => $targetId, 'type' => $type]);
        }, config('planning.reaction_cooldown'));
    }

    public function render()
    {
        $me = $this->me();

        if (! $me) {
            return view('livewire.play.join');
        }

        // Batimento: marca presença sem gravar a cada poll.
        if (! $me->last_seen_at || $me->last_seen_at->lt(now()->subSeconds(8))) {
            $me->forceFill(['last_seen_at' => now()])->save();
        }

        $round = $this->room->rounds()->with('votes')->latest('id')->first();

        return view('livewire.play.table', [
            'me' => $me,
            'round' => $round,
            'seats' => $round->seats($this->room->participants()->orderBy('id')->get()),
            'reactions' => $this->room->recentReactions(),
            'myVote' => $round->votes->firstWhere('participant_id', $me->id)?->value,
        ]);
    }
}
