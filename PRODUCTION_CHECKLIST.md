# Production Deployment Checklist - code-review.webovahlidka.cz

## ✅ Pre-deployment (HOTOVO)

- [x] Aplikace na GitHubu: `https://github.com/MichalKatuscak/code-review`
- [x] `.env` aktualizován pro production
- [x] `docker-compose.yml` aktualizován pro production domain
- [x] Production domain: `https://code-review.webovahlidka.cz`

## 📋 Deployment kroky

### 1. GitHub OAuth App konfigurace

**DŮLEŽITÉ:** Musíte aktualizovat GitHub OAuth App pro novou URL

1. Jděte na: https://github.com/settings/developers
2. Najděte OAuth App s Client ID: `Ov23lihZ4itwhhZs16u2`
3. Aktualizujte:
   - **Homepage URL:** `https://code-review.webovahlidka.cz`
   - **Authorization callback URL:** `https://code-review.webovahlidka.cz/auth/github/callback`

### 2. Nahrání na server

```bash
# Na serveru - naklonovat nebo nahrát soubory
cd /var/www
git clone https://github.com/MichalKatuscak/code-review.git code-review
cd code-review

# Nebo pokud už máte kód lokálně:
# rsync -avz --exclude 'database/autoreview.db' --exclude '.git' \
#   /local/path/ user@server:/var/www/code-review/
```

### 3. Konfigurace .env na serveru

```bash
# Upravit .env s produkčními hodnotami
nano .env
```

**Změnit tyto hodnoty:**
```env
# Database path na serveru
DB_PATH=/var/www/code-review/database/autoreview.db

# Vygenerovat nové klíče
JWT_SECRET=$(openssl rand -hex 32)
ENCRYPTION_KEY=$(openssl rand -base64 32)
GITHUB_WEBHOOK_SECRET=$(openssl rand -hex 32)

# Přidat Claude API klíč
CLAUDE_API_KEY=sk-ant-api03-...
```

### 4. Inicializace databáze

```bash
# Vytvořit adresáře
mkdir -p database storage/logs

# Nastavit oprávnění
chmod 777 database storage

# Inicializovat databázi
php scripts/init-db.php
```

### 5. Spuštění s Docker (Doporučeno)

```bash
# Build a start
docker-compose up -d

# Kontrola
docker-compose ps
docker-compose logs -f
```

**Nebo bez Dockeru:**

```bash
# Systemd service pro queue worker
sudo nano /etc/systemd/system/autoreview-worker.service

# Aktivace
sudo systemctl daemon-reload
sudo systemctl enable autoreview-worker
sudo systemctl start autoreview-worker
```

### 6. Nginx reverse proxy konfigurace

```nginx
server {
    listen 80;
    server_name code-review.webovahlidka.cz;

    location / {
        proxy_pass http://localhost:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

### 7. SSL certifikát

```bash
# Pokud ještě nemáte SSL
sudo certbot --nginx -d code-review.webovahlidka.cz
```

### 8. První přihlášení a konfigurace

1. Otevřít: `https://code-review.webovahlidka.cz`
2. Přihlásit se přes GitHub OAuth
3. Přidat repozitář (např. `MichalKatuscak/code-review`)
4. Aplikace automaticky vytvoří webhook na GitHubu

### 9. Test automatického review

```bash
# Vytvořit test PR v repozitáři
git checkout -b test-auto-review-production
echo "test" > test.txt
git add test.txt
git commit -m "Test automatic review"
git push origin test-auto-review-production

# Vytvořit PR na GitHubu
gh pr create --title "Test automatic review" --body "Testing production deployment"
```

## 🔍 Verifikace

### Zkontrolovat, že vše funguje:

```bash
# 1. Web server běží
curl -I https://code-review.webovahlidka.cz

# 2. Queue worker běží
docker-compose logs worker
# nebo
sudo systemctl status autoreview-worker

# 3. Webhook endpoint je dostupný
curl -X POST https://code-review.webovahlidka.cz/webhook/github

# 4. Databáze obsahuje data
sqlite3 database/autoreview.db "SELECT COUNT(*) FROM repositories;"

# 5. Logy
tail -f storage/logs/*.log
```

## 🔐 Bezpečnostní kontrola

- [ ] `APP_DEBUG=false` v .env
- [ ] `APP_ENV=production` v .env
- [ ] JWT_SECRET je silný a unikátní
- [ ] ENCRYPTION_KEY je silný a unikátní
- [ ] GITHUB_WEBHOOK_SECRET je silný a unikátní
- [ ] CLAUDE_API_KEY je nastaven
- [ ] SSL certifikát je aktivní
- [ ] Oprávnění souborů jsou správně nastavena (database/storage writeable)

## 📊 Monitoring

### Kontrola logů:

```bash
# Docker
docker-compose logs -f web
docker-compose logs -f worker

# Nginx
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log

# Aplikace
tail -f /var/www/code-review/storage/logs/*.log
```

### Restart služeb:

```bash
# Docker
docker-compose restart

# Worker
sudo systemctl restart autoreview-worker

# Nginx
sudo systemctl restart nginx
```

## 🎯 Po nasazení

1. ✅ Pushni změny do GitHubu (aktualizovaný .env.example, docker-compose.yml)
2. ✅ Vytvoř test PR pro ověření automatického review
3. ✅ Zkontroluj, že webhooky fungují
4. ✅ Zkontroluj, že komentáře se objevují na PR
5. ✅ Dokumentuj produkční URL v README

## 🆘 Troubleshooting

### Webhook nefunguje
- Zkontroluj GitHub webhook delivery log
- Ověř, že URL je veřejně přístupná: `curl https://code-review.webovahlidka.cz/webhook/github`
- Zkontroluj webhook secret v .env

### Queue worker neběží
- Docker: `docker-compose logs worker`
- Systemd: `sudo systemctl status autoreview-worker`
- Check DB: `sqlite3 database/autoreview.db "SELECT * FROM jobs ORDER BY id DESC LIMIT 5;"`

### OAuth nefunguje
- Ověř callback URL v GitHub OAuth App
- Zkontroluj CLIENT_ID a CLIENT_SECRET
- Zkontroluj logy aplikace

## 📝 Poznámky

- Webhook URL: `https://code-review.webovahlidka.cz/webhook/github`
- Dashboard: `https://code-review.webovahlidka.cz/dashboard`
- GitHub repo: `https://github.com/MichalKatuscak/code-review`
