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

    public function mount(Room $room): void
    {
        abort_unless($room->user_id === auth()->id(), 403);

        $this->room = $room;
        $this->title = (string) $this->round()->title;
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
        $round->update(['status' => Round::VOTING, 'revealed_at' => null]);
    }

    /** Fecha a rodada atual e abre uma nova (próxima tarefa). */
    public function nextRound(): void
    {
        $this->room->rounds()->create();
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
            'history' => $this->room->rounds()->with('votes')
                ->where('status', Round::REVEALED)->where('id', '!=', $round->id)
                ->latest('id')->get(),
        ]);
    }
}
