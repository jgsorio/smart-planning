<div wire:poll.2s>
    <div class="mb-2 flex items-center justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-widest text-emerald-400">Sprint</p>
            <h1 class="text-xl font-extrabold">{{ $room->name }}</h1>
        </div>
        <button wire:click="leave" wire:confirm="Sair da mesa?" class="rounded-lg bg-white/10 px-3 py-1.5 text-sm hover:bg-white/20">Sair</button>
    </div>

    <x-poker-table :seats="$seats" :round="$round" :stats="$round->isRevealed() ? $round->stats() : null" :me-id="$me->id" :reactions="$reactions" />

    <div class="rounded-2xl bg-slate-900/80 p-4 ring-1 ring-white/10">
        <p class="mb-3 text-center text-sm text-slate-400">
            @if ($round->isRevealed())
                Votos revelados. Aguarde o PO iniciar a próxima rodada.
            @elseif ($myVote !== null)
                Você escolheu <strong class="text-white">{{ $myVote }}</strong>. Clique na carta de novo para recolher.
            @else
                Escolha sua carta{{ $round->title ? ' para “'.$round->title.'”' : '' }}.
            @endif
        </p>

        <div class="flex flex-wrap justify-center gap-2">
            @foreach ($round->cards() as $card)
                <button type="button" wire:key="deck-{{ $card }}" wire:click="vote('{{ $card }}')" @disabled($round->isRevealed())
                    class="grid h-20 w-14 place-items-center rounded-xl text-2xl font-black shadow-lg transition duration-150
                        {{ $myVote === $card ? '-translate-y-3 bg-amber-300 text-slate-950 ring-4 ring-amber-400' : 'bg-white text-slate-900 hover:-translate-y-1.5' }}
                        disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0">
                    {{ $card }}
                </button>
            @endforeach
        </div>
    </div>
</div>
