# Deploy na OCI (GitHub Actions → servidor ARM + Docker Compose)

Fluxo: `push` na `main` → testes → build da imagem (amd64+arm64) no GHCR → SSH no servidor → `docker compose up -d`
(migrations rodam sozinhas no boot do container). PRs rodam só os testes.

## 1. Infraestrutura na OCI (uma vez)
- **VM.Standard.A1.Flex** (ARM), Ubuntu 24.04, compartilhada pelos três sistemas da SmartCode.
- **Security List**, entrada: TCP **22**, **80** e **443** (os runners do GitHub não têm IP fixo). Não abra a 3306.
- **DNS**: registro **A** do domínio apontando para o IP do servidor.

## 2. Preparar o servidor (uma vez)
Rode `infra/setup-server.sh` (pasta acima dos projetos): swap, portas, Docker e a rede `web`.
O HTTPS é do Caddy único em `/opt/proxy` (`infra/docker-compose.yml` e `infra/Caddyfile`).
Crie `/opt/smart-planning/.env` a partir de `deploy/.env.production.example` (`chmod 600`).

## 3. Chave SSH do deploy (uma vez)
```bash
# fora do repositório, para a chave privada não ser commitada
ssh-keygen -t ed25519 -f ~/.ssh/deploy_key -C github-deploy -N ""
ssh-copy-id -i ~/.ssh/deploy_key.pub -o IdentityFile=~/OCI-SSH/smartcode-sistemas.key ubuntu@IP_DO_SERVIDOR
ssh-keyscan -H IP_DO_SERVIDOR                              # saída = EC2_SSH_KNOWN_HOSTS
```

## 4. GitHub
Settings → Environments → crie **production** (opcional: exija aprovação manual). Em Secrets (do environment ou do repo):

| Secret | Valor |
|---|---|
| `EC2_HOST` | IP do servidor |
| `EC2_USER` | usuário SSH (`ubuntu`) |
| `EC2_SSH_KEY` | conteúdo da chave **privada** `~/.ssh/deploy_key` |
| `EC2_SSH_KNOWN_HOSTS` | saída do `ssh-keyscan -H` |

O push da imagem usa o `GITHUB_TOKEN` automático (nenhum PAT necessário). Pacotes GHCR novos nascem
privados; a instância faz login com o token da própria execução, então nada extra a configurar.

## Operação
- Logs: `cd /opt/smart-planning && docker compose logs -f app`
- Rollback: reexecute o workflow de um commit anterior (Actions → Re-run), ou
  `APP_IMAGE=ghcr.io/ORG/REPO:<sha-antigo> docker compose up -d`
- O volume `mysql-data` vive só no disco dessa instância: configure o backup abaixo.

## Backup
`backup.sh` grava o dump em `/opt/smart-planning/backups` (7 dias). Agende com `crontab -e`:
`0 6 * * * bash /opt/smart-planning/backup.sh`

Para copiar para fora do servidor, crie um bucket privado no OCI Object Storage, gere uma
**Pre-Authenticated Request** do bucket só com escrita de objetos e salve a URL (termina em `/o/`)
em `/opt/smart-planning/backup.url` (`chmod 600`). A URL tem validade: renove antes de vencer.

## Trazendo dados de outro servidor
Só se já houver dados a preservar. Pare o app no servidor antigo, gere o dump lá, copie para a EC2 e, depois do primeiro deploy:
```bash
# servidor antigo (APP_IMAGE só precisa estar definida para o compose aceitar o arquivo)
cd /opt/smart-planning && APP_IMAGE=x docker compose stop app
APP_IMAGE=x docker compose exec -T mysql sh -c 'mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > backup.sql

# EC2, com backup.sql em /opt/smart-planning
docker compose exec -T mysql sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < backup.sql
docker compose restart app
```
Use o mesmo `APP_KEY` do servidor antigo.
