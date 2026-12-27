<?php

namespace App\Livewire\Admin;

use App\Models\Room;
use App\Models\Round;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Sala')]
class RoomShow extends Component
{
    public Room $room;

    public string $title = '';

    /** 'fibonacci' ou 'custom' */
    public string $deckType = 'fibonacci';

    /** @var list<string> */
    public array $customCards = [];

    public function mount(Room $room): void
    {
        abort_unless($room->user_id === auth()->id(), 403);

        $this->room = $room;
        $this->title = (string) $this->round()->title;
        $this->deckType = $room->deck === null ? 'fibonacci' : 'custom';
        $this->customCards = $room->deck ?? [];
    }

    private function round(): Round
    {
        return $this->room->rounds()->latest('id')->firstOrFail();
    }

    public function saveTitle(): void
    {
        $this->validate(['title' => ['nullable', 'string', 'max:120']]);

        $this->round()->update(['title' => trim($this->title) ?: null]);
    }

    public function saveDeck(): void
    {
        $this->validate([
            'deckType' => ['required', 'in:fibonacci,custom'],
            'customCards' => ['exclude_if:deckType,fibonacci', 'required', 'array', 'min:2'],
            'customCards.*' => ['exclude_if:deckType,fibonacci', 'in:'.implode(',', config('planning.custom_cards'))],
        ], [
            'customCards.required' => 'Escolha pelo menos 2 cartas.',
            'customCards.min' => 'Escolha pelo menos 2 cartas.',
        ]);

        // Reordena pela lista oficial: a ordem dos cliques não importa.
        $deck = $this->deckType === 'custom'
            ? array_values(array_intersect(config('planning.custom_cards'), $this->customCards))
            : null;

        $this->room->update(['deck' => $deck]);

        $round = $this->round();

        // Rodada revelada fica como está; a mudança vale a partir da próxima votação.
        if (! $round->isRevealed()) {
            $round->update(['deck' => $deck]);
            $round->votes()->whereNotIn('value', $round->cards())->delete();
        }

        session()->flash('deck', 'Cartas atualizadas.');
    }

    public function reveal(bool $force = false): void
    {
        $round = $this->round();
        $participants = $this->room->participants()->count();

        if ($round->isRevealed() || $round->votes()->doesntExist()) {
            return;
        }

        if (! $force && $round->votes()->count() < $participants) {
            return;
        }

        $round->update(['status' => Round::REVEALED, 'revealed_at' => now()]);
    }

    /** Apaga os votos e volta a votar a mesma tarefa. */
    public function revote(): void
    {
        $round = $this->round();
        $round->votes()->delete();
        $round->update(['status' => Round::VOTING, 'revealed_at' => null, 'deck' => $this->room->deck]);
    }

    /** Fecha a rodada atual e abre uma nova (próxima tarefa). */
    public function nextRound(): void
    {
        $this->room->rounds()->create(['deck' => $this->room->deck]);
        $this->title = '';
    }

    public function removeParticipant(int $id): void
    {
        $this->room->participants()->whereKey($id)->delete();
    }

    public function render()
    {
        $round = $this->round()->load('votes');

        return view('livewire.admin.room-show', [
            'round' => $round,
            'participants' => $this->room->participants()->orderBy('id')->get(),
            'reactions' => $this->room->recentReactions(),
            'history' => $this->room->rounds()->with('votes')
                ->where('status', Round::REVEALED)->where('id', '!=', $round->id)
                ->latest('id')->get(),
        ]);
    }
}
