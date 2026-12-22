<div class="mx-auto max-w-sm pt-8">
    <h1 class="text-2xl font-extrabold">Criar conta</h1>
    <p class="mt-1 text-sm text-slate-400">Para criar salas e conduzir o planning.</p>
    <form wire:submit="register" class="mt-6 space-y-4 rounded-2xl bg-slate-900 p-6 ring-1 ring-white/10">
        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-300">Nome</label>
            <input id="name" type="text" wire:model="name" autocomplete="name" class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('name') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-300">E-mail</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('email') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-300">Senha (mín. 8 caracteres)</label>
            <input id="password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('password') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-300">Confirmar senha</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('password_confirmation') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <button class="w-full rounded-lg bg-emerald-500 py-2.5 font-semibold text-slate-950 hover:bg-emerald-400">Criar conta</button>
    </form>
    <p class="mt-4 text-center text-sm text-slate-400">Já tem conta? <a href="{{ route('login') }}" class="text-emerald-400 hover:underline">Entrar</a></p>
</div>
