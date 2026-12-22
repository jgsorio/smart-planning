# Deploy na AWS (GitHub Actions → EC2 + Docker Compose)

Fluxo: `push` na `main` → testes → build da imagem (amd64+arm64) no GHCR → SSH na EC2 → `docker compose up -d`
(migrations rodam sozinhas no boot do container). PRs rodam só os testes.

## 1. Infraestrutura na AWS (uma vez)
- **EC2**: Ubuntu 24.04, `t3.micro` (x86, 1 GB, uso pequeno) ou `t3.small` (2 GB), disco gp3 de 20 GB ou mais. Região sugerida: `sa-east-1`.
- **Swap** (obrigatório na `t3.micro`), na instância:
  `sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile && echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab`
- **Elastic IP** associado à instância (sem ele o IP muda ao parar/iniciar).
- **Security Group**, entrada: TCP **80** e **443** de `0.0.0.0/0`; TCP **22** de `0.0.0.0/0`, porque os runners do
  GitHub não têm IP fixo (o acesso é só por chave). Não abra a 3306.
- **DNS**: registro **A** do domínio apontando para o Elastic IP (o Caddy emite o HTTPS sozinho).

## 2. Preparar a instância (uma vez)
```bash
# Docker + plugin compose
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER      # relogar depois

sudo mkdir -p /opt/smart-planning && sudo chown $USER /opt/smart-planning
cp .env.production.example /opt/smart-planning/.env   # (copie o conteúdo de deploy/.env.production.example)
nano /opt/smart-planning/.env       # domínio, APP_KEY, senhas
chmod 600 /opt/smart-planning/.env
```

## 3. Chave SSH do deploy (uma vez)
```bash
# fora do repositório, para a chave privada não ser commitada
ssh-keygen -t ed25519 -f ~/.ssh/deploy_key -C github-deploy -N ""
ssh-copy-id -i ~/.ssh/deploy_key.pub -o IdentityFile=~/.ssh/smart-planning.pem ubuntu@ELASTIC_IP
ssh-keyscan -H ELASTIC_IP                              # saída = EC2_SSH_KNOWN_HOSTS
```

## 4. GitHub
Settings → Environments → crie **production** (opcional: exija aprovação manual). Em Secrets (do environment ou do repo):

| Secret | Valor |
|---|---|
| `EC2_HOST` | Elastic IP ou hostname |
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

## Backup para o S3 (uma vez)
1. Crie um bucket privado e, se quiser, uma regra de ciclo de vida para expirar backups antigos.
2. Crie uma IAM Role para EC2 com `s3:PutObject` em `arn:aws:s3:::SEU_BUCKET/*` e associe à instância
   (assim não há chave da AWS no servidor).
3. Na instância: `sudo snap install aws-cli --classic`
4. Depois do primeiro deploy, teste com `bash /opt/smart-planning/backup.sh SEU_BUCKET` e agende em `crontab -e`:
   `0 6 * * * PATH=$PATH:/snap/bin bash /opt/smart-planning/backup.sh SEU_BUCKET` (06:00 UTC).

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
