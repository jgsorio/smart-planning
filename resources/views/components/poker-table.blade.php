@props(['seats', 'round', 'stats' => null, 'meId' => null, 'admin' => false])
@php
    $n = $seats->count();
    $revealed = $round->isRevealed();
    $voted = $seats->where('voted', true)->count();
    $spread = $revealed && $stats && $stats['min'] != $stats['max'];
@endphp

<div class="relative mx-auto mb-6 aspect-square w-full max-w-[760px] [container-type:inline-size]">
    {{-- Mesa --}}
    <div class="absolute inset-[16%] rounded-full border-[1.4cqw] border-amber-950 bg-[radial-gradient(circle_at_50%_40%,#15803d,#064e3b_75%)] shadow-[0_3cqw_8cqw_rgba(0,0,0,.6),inset_0_0_6cqw_rgba(0,0,0,.45)]">
        <div class="absolute inset-0 grid place-items-center p-[9cqw] text-center">
            @if ($n === 0)
                <p class="text-[max(12px,2.4cqw)] text-emerald-100/80">Ninguém sentou ainda.<br>Compartilhe o link da sala.</p>
            @elseif (! $revealed)
                <div>
                    <p class="line-clamp-2 text-[max(12px,2.6cqw)] font-semibold text-white">{{ $round->title ?: 'Aguardando a próxima tarefa' }}</p>
                    <p class="mt-[1cqw] text-[max(24px,6cqw)] font-black leading-none text-amber-300">{{ $voted }}<span class="text-emerald-100/60">/{{ $n }}</span></p>
                    <p class="mt-[.6cqw] text-[max(11px,2cqw)] text-emerald-100/70">{{ $voted === $n ? 'Todos votaram!' : 'votaram' }}</p>
                </div>
            @elseif ($stats)
                <div class="w-full">
                    <p class="line-clamp-1 text-[max(11px,2.2cqw)] font-semibold text-white/90">{{ $round->title }}</p>
                    <div class="mt-[1cqw] grid grid-cols-3 items-end gap-[1cqw]">
                        <div>
                            <p class="text-[max(10px,1.7cqw)] uppercase tracking-wider text-sky-200">Menor</p>
                            <p class="text-[max(20px,5cqw)] font-black leading-none text-sky-300">{{ $stats['min'] }}</p>
                        </div>
                        <div>
                            <p class="text-[max(10px,1.7cqw)] uppercase tracking-wider text-emerald-100">Média</p>
                            <p class="text-[max(26px,7cqw)] font-black leading-none text-white">{{ rtrim(rtrim(number_format($stats['average'], 1, ',', ''), '0'), ',') }}</p>
                        </div>
                        <div>
                            <p class="text-[max(10px,1.7cqw)] uppercase tracking-wider text-amber-200">Maior</p>
                            <p class="text-[max(20px,5cqw)] font-black leading-none text-amber-300">{{ $stats['max'] }}</p>
                        </div>
                    </div>
                    <p class="mt-[1.4cqw] text-[max(11px,2cqw)] text-emerald-100/80">
                        Carta sugerida: <strong class="rounded bg-white px-[.8cqw] py-[.1cqw] text-slate-900">{{ $stats['suggestion'] }}</strong>
                    </p>
                </div>
            @else
                <p class="text-[max(12px,2.4cqw)] text-emerald-100/80">Sem votos numéricos nesta rodada.</p>
            @endif
        </div>
    </div>

    @foreach ($seats as $i => $seat)
        @php
            $angle = deg2rad(90 + 360 * $i / max($n, 1)); // primeiro assento embaixo
            $seatX = 50 + 41 * cos($angle);
            $seatY = 50 + 41 * sin($angle);
            $cardX = 50 + 25 * cos($angle);
            $cardY = 50 + 25 * sin($angle);
            $isMin = $spread && is_numeric($seat['value']) && (float) $seat['value'] == $stats['min'];
            $isMax = $spread && is_numeric($seat['value']) && (float) $seat['value'] == $stats['max'];
        @endphp

        {{-- Carta na mesa --}}
        <div wire:key="card-{{ $seat['id'] }}" class="absolute [perspective:60cqw]"
             style="left: {{ $cardX }}%; top: {{ $cardY }}%; width: 8cqw; height: 11.5cqw; transform: translate(-50%, -50%) rotate({{ $i % 2 ? 4 : -4 }}deg);">
            @if ($seat['voted'])
                <div class="relative h-full w-full transition-transform duration-700 [transform-style:preserve-3d] {{ $revealed ? '[transform:rotateY(180deg)]' : '' }}">
                    <div class="absolute inset-0 rounded-[1cqw] border-[.5cqw] border-white bg-[repeating-linear-gradient(45deg,#1d4ed8,#1d4ed8_.8cqw,#1e3a8a_.8cqw,#1e3a8a_1.6cqw)] shadow-lg [backface-visibility:hidden]"></div>
                    <div class="absolute inset-0 grid place-items-center rounded-[1cqw] bg-white font-black text-slate-900 shadow-lg [backface-visibility:hidden] [transform:rotateY(180deg)]
                        {{ $isMin ? 'ring-[.7cqw] ring-sky-400' : '' }} {{ $isMax ? 'ring-[.7cqw] ring-amber-400' : '' }}">
                        <span class="text-[max(14px,3.8cqw)]">{{ $seat['value'] }}</span>
                    </div>
                </div>
            @else
                <div class="h-full w-full rounded-[1cqw] border-[.3cqw] border-dashed border-white/20"></div>
            @endif
        </div>

        {{-- Assento --}}
        <div wire:key="seat-{{ $seat['id'] }}" class="group absolute flex flex-col items-center transition-opacity {{ $seat['online'] ? '' : 'opacity-45' }}"
             style="left: {{ $seatX }}%; top: {{ $seatY }}%; width: 18cqw; transform: translate(-50%, -50%);">
            <div class="relative">
                <x-avatar :gender="$seat['gender']" :seed="$seat['id']"
                    class="h-[11cqw] w-[11cqw] ring-[.6cqw] {{ $seat['id'] === $meId ? 'ring-amber-400' : ($seat['voted'] ? 'ring-emerald-400' : 'ring-white/20') }}" />
                @if ($seat['voted'])
                    <span class="absolute -right-[.6cqw] -top-[.6cqw] grid h-[3.6cqw] w-[3.6cqw] place-items-center rounded-full bg-emerald-400 text-[max(9px,2cqw)] font-bold text-slate-950">✓</span>
                @endif
                @if ($admin)
                    <button type="button" wire:click="removeParticipant({{ $seat['id'] }})" wire:confirm="Remover {{ $seat['name'] }} da mesa?"
                        class="absolute -left-[.6cqw] -top-[.6cqw] hidden h-[3.6cqw] min-h-5 w-[3.6cqw] min-w-5 place-items-center rounded-full bg-rose-500 text-[max(9px,2cqw)] font-bold text-white group-hover:grid"
                        title="Remover da mesa">×</button>
                @endif
            </div>
            <span class="-mt-[1.6cqw] max-w-full truncate rounded-full bg-slate-900/90 px-[1.6cqw] py-[.3cqw] text-[max(10px,1.9cqw)] font-medium text-white shadow">
                {{ $seat['name'] }}{{ $seat['id'] === $meId ? ' (você)' : '' }}
            </span>
        </div>
    @endforeach
</div>
