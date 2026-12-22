<div class="mx-auto max-w-md pt-10">
    <p class="text-center text-sm uppercase tracking-widest text-emerald-400">Planning Poker</p>
    <h1 class="mt-1 text-center text-3xl font-extrabold">{{ $room->name }}</h1>
    <p class="mt-2 text-center text-slate-400">Escolha seu personagem e sente-se à mesa.</p>

    <form wire:submit="join" class="mt-8 space-y-6 rounded-2xl bg-slate-900 p-6 ring-1 ring-white/10">
        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-300">Seu nome</label>
            <input id="name" type="text" wire:model="name" maxlength="40" autofocus autocomplete="off"
                class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400"
                placeholder="Como o time te chama?">
            @error('name') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="mb-2 text-sm font-medium text-slate-300">Personagem</legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach (['male' => 'Homem', 'female' => 'Mulher'] as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" wire:model.live="gender" value="{{ $value }}" class="peer sr-only">
                        <div class="flex flex-col items-center gap-2 rounded-xl bg-slate-800 p-4 ring-1 ring-white/10 transition peer-checked:bg-emerald-500/10 peer-checked:ring-2 peer-checked:ring-emerald-400">
                            <x-avatar :gender="$value" :seed="$value === 'male' ? 3 : 8" class="h-20 w-20" />
                            <span class="text-sm font-medium">{{ $label }}</span>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('gender') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </fieldset>

        <button class="w-full rounded-lg bg-emerald-500 py-2.5 font-semibold text-slate-950 hover:bg-emerald-400">Sentar à mesa</button>
    </form>
</div>
