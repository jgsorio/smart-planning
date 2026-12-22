# Smart Planning

SaaS de Planning Poker. Laravel 12 · Livewire 4 · MySQL · Tailwind 4.

## Rodando

```bash
docker compose up -d --wait   # MySQL 8.4 (usuário/senha/banco já batem com o .env)
composer install && npm install
php artisan migrate
composer run dev              # ou: php artisan serve + npm run dev
```

Ajuste `APP_URL` no `.env` para a URL real: é ela que forma o link público da sala.

## Fluxo

1. O PO cria conta em `/register` e cria uma sala (sprint) em `/admin`.
2. O link `/s/{token}` é copiado e enviado ao time.
3. Cada pessoa entra só com nome + personagem (homem/mulher) e senta à mesa redonda.
4. Todos escolhem uma carta (Fibonacci); ela vai para a mesa virada para baixo.
5. Com todos votados, o PO revela: aparecem menor, maior, média e a carta sugerida.
6. "Próxima tarefa" abre nova rodada; "Votar novamente" zera a atual.

## Notas

- Tempo real por polling do Livewire (2s). Para websockets, trocar por Laravel Reverb + eventos.
- Os votos só saem do servidor depois de revelados (`Round::seats()`).
- Baralho e tempo de "ausente" em `config/planning.php`.
- Testes: `php artisan test`.
- Deploy (GitHub Actions → AWS EC2): veja `deploy/README.md`.
