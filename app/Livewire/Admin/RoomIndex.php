<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Minhas salas')]
class RoomIndex extends Component
{
    public string $name = '';

    public function create()
    {
        $data = $this->validate(['name' => ['required', 'string', 'max:80']], [], ['name' => 'nome da sprint']);

        $room = auth()->user()->rooms()->create($data);

        return redirect()->route('admin.rooms.show', $room);
    }

    public function delete(int $id): void
    {
        auth()->user()->rooms()->whereKey($id)->delete();
    }

    public function render()
    {
        return view('livewire.admin.room-index', [
            'rooms' => auth()->user()->rooms()->withCount('participants')->latest()->get(),
        ]);
    }
}
