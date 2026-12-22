<x-layouts.app>
    <section class="mx-auto max-w-2xl py-16 text-center">
        <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Planning Poker <span class="text-emerald-400">à mesa</span></h1>
        <p class="mt-5 text-lg text-slate-300">
            Crie uma sala para a sprint, compartilhe o link e o time se senta ao redor da mesa só com o nome.
            Cada um escolhe sua carta virada para baixo — você revela tudo de uma vez.
        </p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('register') }}" class="rounded-xl bg-emerald-500 px-5 py-3 font-semibold text-slate-950 hover:bg-emerald-400">Começar agora</a>
            <a href="{{ route('login') }}" class="rounded-xl bg-white/10 px-5 py-3 font-semibold hover:bg-white/20">Entrar</a>
        </div>
    </section>
</x-layouts.app>
