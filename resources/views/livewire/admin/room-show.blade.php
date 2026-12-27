<div wire:poll.2s>
    @php
        $stats = $round->isRevealed() ? $round->stats() : null;
        $seats = $round->seats($participants);
        $votedCount = $seats->where('voted', true)->count();
        $allVoted = $participants->isNotEmpty() && $votedCount === $participants->count();
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.rooms') }}" class="text-sm text-slate-400 hover:text-white">← Minhas salas</a>
            <h1 class="text-2xl font-extrabold">{{ $room->name }}</h1>
        </div>
        <div class="flex items-center gap-2 rounded-xl bg-slate-900 p-2 ring-1 ring-white/10" x-data="{ ok: false }">
            <code class="max-w-[16rem] truncate px-2 text-sm text-emerald-300">{{ $room->play_url }}</code>
            <button type="button" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-sm font-semibold text-slate-950 hover:bg-emerald-400"
                x-on:click="navigator.clipboard.writeText(@js($room->play_url)); ok = true; setTimeout(() => ok = false, 1800)"
                x-text="ok ? 'Copiado!' : 'Copiar link'">Copiar link</button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <x-poker-table :seats="$seats" :round="$round" :stats="$stats" :admin="true" :reactions="$reactions" />

        <aside class="space-y-4">
            <section class="rounded-2xl bg-slate-900 p-4 ring-1 ring-white/10">
                <label for="title" class="mb-1 block text-sm font-medium text-slate-300">Tarefa em votação</label>
                <input id="title" type="text" wire:model="title" wire:change="saveTitle" maxlength="120" placeholder="Ex.: PROJ-123 Login com SSO"
                    class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
                @error('title') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror

                <div class="mt-4 space-y-2">
                    @if (! $round->isRevealed())
                        <button wire:click="reveal" @disabled(! $allVoted)
                            class="w-full rounded-lg bg-amber-400 py-2.5 font-bold text-slate-950 hover:bg-amber-300 disabled:cursor-not-allowed disabled:opacity-40">
                            Revelar cartas ({{ $votedCount }}/{{ $participants->count() }})
                        </button>
                        @if (! $allVoted && $votedCount > 0)
                            <button wire:click="reveal(true)" wire:confirm="Nem todos votaram. Revelar assim mesmo?"
                                class="w-full rounded-lg bg-white/10 py-2 text-sm hover:bg-white/20">Revelar assim mesmo</button>
                        @endif
                    @else
                        <button wire:click="nextRound" class="w-full rounded-lg bg-emerald-500 py-2.5 font-bold text-slate-950 hover:bg-emerald-400">Próxima tarefa</button>
                        <button wire:click="revote" class="w-full rounded-lg bg-white/10 py-2 text-sm hover:bg-white/20">Votar novamente</button>
                    @endif
                </div>
            </section>

            <section class="rounded-2xl bg-slate-900 p-4 ring-1 ring-white/10">
                <h2 class="mb-2 text-sm font-semibold text-slate-300">Cartas do jogo</h2>

                <div class="flex gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" wire:model.live="deckType" value="fibonacci" class="accent-emerald-500"> Fibonacci</label>
                    <label class="flex items-center gap-2"><input type="radio" wire:model.live="deckType" value="custom" class="accent-emerald-500"> Personalizada</label>
                </div>

                @if ($deckType === 'custom')
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach (config('planning.custom_cards') as $card)
                            <label wire:key="pick-{{ $card }}" class="cursor-pointer">
                                <input type="checkbox" wire:model="customCards" value="{{ $card }}" class="peer sr-only">
                                <span class="grid h-11 w-9 place-items-center rounded-lg bg-slate-800 text-sm font-bold text-slate-400 ring-1 ring-white/10 peer-checked:bg-white peer-checked:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400">{{ $card }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 text-xs text-slate-400">{{ implode(' · ', config('planning.deck')) }}</p>
                @endif

                @error('customCards') <p class="mt-2 text-sm text-rose-400">{{ $message }}</p> @enderror
                @if (session('deck')) <p class="mt-2 text-sm text-emerald-400">{{ session('deck') }}</p> @endif

                <button wire:click="saveDeck" class="mt-3 w-full rounded-lg bg-white/10 py-2 text-sm hover:bg-white/20">Aplicar cartas</button>
            </section>

            <section class="rounded-2xl bg-slate-900 p-4 ring-1 ring-white/10">
                <h2 class="mb-2 text-sm font-semibold text-slate-300">Participantes ({{ $participants->count() }})</h2>
                <ul class="space-y-1.5 text-sm">
                    @forelse ($seats as $seat)
                        <li wire:key="p-{{ $seat['id'] }}" class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2 truncate">
                                <span class="h-2 w-2 rounded-full {{ $seat['online'] ? 'bg-emerald-400' : 'bg-slate-600' }}"></span>
                                <span class="truncate">{{ $seat['name'] }}</span>
                            </span>
                            <span class="shrink-0 text-xs {{ $seat['voted'] ? 'text-emerald-400' : 'text-slate-500' }}">{{ $seat['voted'] ? 'votou' : 'pensando…' }}</span>
                        </li>
                    @empty
                        <li class="text-slate-500">Aguardando o time entrar pelo link.</li>
                    @endforelse
                </ul>
            </section>

            @if ($history->isNotEmpty())
                <section class="rounded-2xl bg-slate-900 p-4 ring-1 ring-white/10">
                    <h2 class="mb-2 text-sm font-semibold text-slate-300">Rodadas anteriores</h2>
                    <ul class="space-y-1.5 text-sm">
                        @foreach ($history as $past)
                            @php($s = $past->stats())
                            <li wire:key="h-{{ $past->id }}" class="flex items-center justify-between gap-2">
                                <span class="truncate text-slate-300">{{ $past->title ?: 'Sem título' }}</span>
                                <span class="shrink-0 text-xs text-slate-400">
                                    {{ $s ? 'média '.rtrim(rtrim(number_format($s['average'], 1, ',', ''), '0'), ',').' · sug. '.$s['suggestion'] : '—' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>
</div>
