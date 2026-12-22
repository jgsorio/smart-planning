<div class="mx-auto max-w-sm pt-8">
    <h1 class="text-2xl font-extrabold">Entrar</h1>
    <p class="mt-1 text-sm text-slate-400">Acesse o painel do PO / Scrum Master.</p>
    <form wire:submit="login" class="mt-6 space-y-4 rounded-2xl bg-slate-900 p-6 ring-1 ring-white/10">
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-300">E-mail</label>
            <input id="email" type="email" wire:model="email" autocomplete="username" class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('email') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-300">Senha</label>
            <input id="password" type="password" wire:model="password" autocomplete="current-password" class="w-full rounded-lg border-0 bg-slate-800 px-3 py-2.5 text-white ring-1 ring-white/10 focus:ring-2 focus:ring-emerald-400">
            @error('password') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-300"><input type="checkbox" wire:model="remember" class="rounded"> Manter conectado</label>
        <button class="w-full rounded-lg bg-emerald-500 py-2.5 font-semibold text-slate-950 hover:bg-emerald-400">Entrar</button>
    </form>
    <p class="mt-4 text-center text-sm text-slate-400">Sem conta? <a href="{{ route('register') }}" class="text-emerald-400 hover:underline">Criar conta</a></p>
</div>
