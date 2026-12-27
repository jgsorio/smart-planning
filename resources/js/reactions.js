// Arremessos e reações na mesa. O servidor entrega os envios pelo poll; aqui só se anima.

const SVG = {
    paper: '<svg viewBox="0 0 32 32" width="1em" height="1em"><path d="M9 4l9-2 8 6 4 9-5 9-10 4-9-5-4-10z" fill="#f1f5f9" stroke="#94a3b8" stroke-width="1.5" stroke-linejoin="round"/><path d="M9 4l5 9-8 3m8-3l12-5m-12 5l3 9 8 4m-8-4l-11 3" fill="none" stroke="#94a3b8" stroke-width="1.2"/></svg>',
    // O bico aponta para a direita: a rotação do voo parte daí.
    plane: '<svg viewBox="0 0 32 32" width="1em" height="1em"><path d="M2 5l29 11L2 27l6-11z" fill="#f8fafc" stroke="#64748b" stroke-width="1.5" stroke-linejoin="round"/><path d="M8 16h23" stroke="#64748b" stroke-width="1.5"/></svg>',
};

// Objetos que "machucam": o personagem atingido treme.
const HITS = ['paper', 'plane', 'tomato'];

// Acima disso sem poll, a aba estava parada: o que chegou é passado.
const STALE_MS = 6000;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('reactions', ({ me, throws, emotes, cooldown }) => ({
        menu: null,
        muted: localStorage.getItem('sp_muted') === '1',
        lastId: 0,
        lastSync: null,
        readyAt: 0,
        observer: null,

        init() {
            this.sync();
            this.observer = new MutationObserver(() => this.sync());
            this.observer.observe(this.$refs.feed, { attributes: true, attributeFilter: ['data-feed'] });
        },

        destroy() {
            this.observer?.disconnect();
        },

        sync() {
            const { items } = JSON.parse(this.$refs.feed.dataset.feed);
            // Na primeira leitura e na volta de uma aba parada, só marca como visto.
            const animate = this.lastSync !== null && Date.now() - this.lastSync < STALE_MS && !document.hidden;
            this.lastSync = Date.now();

            for (const item of items) {
                if (item.id <= this.lastId) continue;
                this.lastId = item.id;
                // Os meus já foram animados no clique.
                if (animate && item.from !== me) this.play(item.type, item.from, item.to);
            }
        },

        get options() {
            const set = this.menu?.id === me ? emotes : throws;

            return Object.keys(set).map((type) => ({ type }));
        },

        icon(type) {
            return SVG[type] ?? throws[type] ?? emotes[type];
        },

        toggle(id) {
            if (this.menu?.id === id) {
                this.menu = null;

                return;
            }

            const seat = this.locate(id);
            if (!seat) return;

            const { width, height } = this.$root.getBoundingClientRect();
            this.menu = {
                id,
                // Preso à largura da mesa, para não sair da tela no celular.
                x: Math.min(64, Math.max(36, (seat.x / width) * 100)),
                y: ((seat.y + (seat.y > height / 2 ? -seat.size - 24 : seat.size / 2 + 16)) / height) * 100,
            };
        },

        send(type) {
            const target = this.menu.id === me ? null : this.menu.id;
            this.menu = null;

            if (Date.now() < this.readyAt) return;
            this.readyAt = Date.now() + cooldown * 1000 + 200;

            this.play(type, me, target);
            this.$wire.react(type, target);
        },

        toggleMute() {
            this.muted = !this.muted;
            localStorage.setItem('sp_muted', this.muted ? '1' : '0');
            if (this.muted) this.$refs.layer.replaceChildren();
        },

        /** Centro e tamanho do personagem, relativos à mesa. */
        locate(id) {
            const el = this.$root.querySelector(`[data-seat="${id}"]`);
            if (!el) return null;

            const box = el.getBoundingClientRect();
            const root = this.$root.getBoundingClientRect();

            return { el, x: box.left - root.left + box.width / 2, y: box.top - root.top + box.height / 2, size: box.width };
        },

        play(type, fromId, toId) {
            if (this.muted) return;

            const from = this.locate(fromId);
            const to = toId === null ? null : this.locate(toId);
            if (!from || (toId !== null && !to)) return;

            const size = from.size * 0.55;
            const node = document.createElement('div');
            node.innerHTML = this.icon(type);
            node.style.cssText = `position:absolute;left:0;top:0;line-height:1;font-size:${size}px;`;
            this.$refs.layer.append(node);

            const at = (x, y, rotate = 0, scale = 1) => `translate(${x - size / 2}px, ${y - size / 2}px) rotate(${rotate}deg) scale(${scale})`;
            const run = (frames, options) => node.animate(frames, { fill: 'forwards', ...options }).finished;
            const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (still) {
                const spot = to ?? from;
                run([{ transform: at(spot.x, spot.y), opacity: 1 }, { transform: at(spot.x, spot.y), opacity: 1 }], { duration: 1500 })
                    .then(() => node.remove());

                return;
            }

            if (!to) {
                const drift = (Math.random() - 0.5) * from.size;
                run([
                    { transform: at(from.x, from.y, 0, 0.3), opacity: 0 },
                    { transform: at(from.x, from.y - from.size * 0.6, 0, 1.4), opacity: 1, offset: 0.2 },
                    { transform: at(from.x + drift, from.y - from.size * 1.8, 0, 1.2), opacity: 0 },
                ], { duration: 2200, easing: 'ease-out' }).then(() => node.remove());

                return;
            }

            // Voo em arco: uma parábola amostrada em quadros.
            const lift = Math.max(from.size, Math.hypot(to.x - from.x, to.y - from.y) * 0.3);
            const spin = type === 'paper' || type === 'tomato' ? 720 : 0;
            const frames = Array.from({ length: 21 }, (_, i) => {
                const t = i / 20;
                const x = from.x + (to.x - from.x) * t;
                const y = from.y + (to.y - from.y) * t - 4 * lift * t * (1 - t);
                // O aviãozinho acompanha a inclinação da curva.
                const heading = Math.atan2(to.y - from.y - 4 * lift * (1 - 2 * t), to.x - from.x) * (180 / Math.PI);

                return { transform: at(x, y, type === 'plane' ? heading : spin * t) };
            });

            run(frames, { duration: 800 }).then(() => {
                if (HITS.includes(type)) {
                    to.el.animate(
                        [0, -12, 10, -7, 4, 0].map((deg) => ({ transform: `rotate(${deg}deg) translateX(${deg / 3}px)` })),
                        { duration: 450 },
                    );
                }

                const fall = HITS.includes(type) ? to.size * 0.7 : -to.size * 0.4;

                return run([
                    { transform: at(to.x, to.y, 0, 1.5), opacity: 1 },
                    { transform: at(to.x, to.y + fall, spin ? 90 : 0, 1), opacity: 0 },
                ], { duration: 700, easing: 'ease-in' });
            }).then(() => node.remove(), () => node.remove());
        },
    }));
});
