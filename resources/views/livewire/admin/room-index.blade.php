<div>
    <h1 class="text-2xl font-extrabold">Minhas salas</h1>

    <form wire:submit="create" class="mt-5 flex flex-col gap-2 sm:flex-row">
        <div class="flex-1">
            <input type="text" wire:model="name" maxlength="80" placeholder="Nome da nova sprint (ex.: Sprint 42)"
                class="w-full rounded-lg border-0 bg-slate-900 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('name') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <button class="rounded-lg bg-emerald-500 px-5 py-2.5 font-semibold text-slate-950 hover:bg-emerald-400">Criar sala</button>
    </form>

    <div class="mt-8 grid gap-3 sm:grid-cols-2">
        @forelse ($rooms as $room)
            <div wire:key="room-{{ $room->id }}" class="rounded-2xl bg-slate-900 p-5 ring-1 ring-white/10">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold">{{ $room->name }}</h2>
                        <p class="text-sm text-slate-400">{{ $room->participants_count }} {{ $room->participants_count === 1 ? 'participante' : 'participantes' }} · criada {{ $room->created_at->diffForHumans() }}</p>
                    </div>
                    <button wire:click="delete({{ $room->id }})" wire:confirm="Excluir a sala “{{ $room->name }}” e todo o histórico?" class="text-sm text-slate-500 hover:text-rose-400">Excluir</button>
                </div>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('admin.rooms.show', $room) }}" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-sm font-semibold text-slate-950 hover:bg-emerald-400">Abrir mesa</a>
                    <button type="button" x-data="{ ok: false }"
                        x-on:click="navigator.clipboard.writeText(@js($room->play_url)); ok = true; setTimeout(() => ok = false, 1800)"
                        class="rounded-lg bg-white/10 px-3 py-1.5 text-sm hover:bg-white/20" x-text="ok ? 'Link copiado!' : 'Copiar link'">Copiar link</button>
                </div>
            </div>
        @empty
            <p class="text-slate-400 sm:col-span-2">Nenhuma sala ainda. Crie a primeira acima.</p>
        @endforelse
    </div>
</div>
