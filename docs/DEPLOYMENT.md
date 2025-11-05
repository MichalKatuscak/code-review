# Deployment Guide

Návod pro nasazení AutoReview AI na produkční server.

## Požadavky na server

- Ubuntu 20.04+ nebo jiná Linux distribuce
- PHP 8.1 nebo novější
- SQLite 3
- Apache nebo Nginx
- SSL certifikát (Let's Encrypt doporučeno)
- Veřejná IP adresa (pro GitHub webhooks)

## Metoda 1: Docker (Doporučeno)

### 1. Příprava serveru

```bash
# Instalace Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Instalace Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose
```

### 2. Nahrání aplikace

```bash
# Vytvořit adresář
sudo mkdir -p /var/www/autoreview-ai
cd /var/www/autoreview-ai

# Nahrát soubory (pomocí git, scp, nebo rsync)
git clone https://github.com/your-username/autoreview-ai.git .
```

### 3. Konfigurace

```bash
# Zkopírovat a upravit .env
cp .env.example .env
nano .env
```

Důležité proměnné v `.env`:
```
APP_ENV=production
APP_URL=https://your-domain.com
APP_DEBUG=false

GITHUB_CLIENT_ID=your_client_id
GITHUB_CLIENT_SECRET=your_client_secret
GITHUB_REDIRECT_URI=https://your-domain.com/auth/github/callback
GITHUB_WEBHOOK_SECRET=your_webhook_secret

CLAUDE_API_KEY=your_claude_api_key

JWT_SECRET=generated_random_string
ENCRYPTION_KEY=generated_random_key
```

### 4. Spuštění

```bash
# Build a start kontejnerů
sudo docker-compose up -d

# Kontrola logů
sudo docker-compose logs -f
```

### 5. Nastavení reverse proxy (Nginx)

```nginx
server {
    listen 80;
    server_name your-domain.com;

    location / {
        proxy_pass http://localhost:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

### 6. SSL certifikát

```bash
# Instalace Certbot
sudo apt install certbot python3-certbot-nginx

# Získání certifikátu
sudo certbot --nginx -d your-domain.com
```

## Metoda 2: Manuální instalace

### 1. Instalace závislostí

```bash
# PHP a rozšíření
sudo apt update
sudo apt install php8.1 php8.1-fpm php8.1-sqlite3 php8.1-curl php8.1-zip php8.1-mbstring

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Apache
sudo apt install apache2
sudo a2enmod rewrite
sudo a2enmod proxy
sudo a2enmod proxy_fcgi
```

### 2. Konfigurace Apache

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/autoreview-ai/public

    <Directory /var/www/autoreview-ai/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/autoreview-error.log
    CustomLog ${APACHE_LOG_DIR}/autoreview-access.log combined
</VirtualHost>
```

### 3. Nahrání a konfigurace aplikace

```bash
cd /var/www/autoreview-ai
composer install --no-dev --optimize-autoloader
cp .env.example .env
nano .env
php scripts/init-db.php

# Nastavení oprávnění
sudo chown -R www-data:www-data /var/www/autoreview-ai
sudo chmod -R 755 /var/www/autoreview-ai
sudo chmod -R 777 /var/www/autoreview-ai/database
sudo chmod -R 777 /var/www/autoreview-ai/storage
```

### 4. Spuštění queue workeru jako služby

Vytvořit systemd service:

```bash
sudo nano /etc/systemd/system/autoreview-worker.service
```

Obsah:
```ini
[Unit]
Description=AutoReview AI Queue Worker
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/autoreview-ai
ExecStart=/usr/bin/php /var/www/autoreview-ai/scripts/queue-worker.php
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Aktivace:
```bash
sudo systemctl daemon-reload
sudo systemctl enable autoreview-worker
sudo systemctl start autoreview-worker
sudo systemctl status autoreview-worker
```

## GitHub konfigurace

### OAuth App

1. GitHub → Settings → Developer settings → OAuth Apps → New OAuth App
2. Nastavení:
   - **Application name:** AutoReview AI
   - **Homepage URL:** `https://your-domain.com`
   - **Authorization callback URL:** `https://your-domain.com/auth/github/callback`

### Webhook URL

Po přidání repozitáře v aplikaci se automaticky vytvoří webhook na:
```
https://your-domain.com/webhook/github
```

Ujistěte se, že tato URL je veřejně přístupná.

## Monitoring

### Kontrola logů

Docker:
```bash
docker-compose logs -f web
docker-compose logs -f worker
```

Manuální instalace:
```bash
# Apache logy
sudo tail -f /var/log/apache2/autoreview-error.log

# Worker logy
sudo journalctl -u autoreview-worker -f

# Aplikační logy
tail -f /var/www/autoreview-ai/storage/logs/*.log
```

### Restart služeb

Docker:
```bash
docker-compose restart
```

Manuální:
```bash
sudo systemctl restart apache2
sudo systemctl restart autoreview-worker
```

## Backup

### Zálohování databáze

```bash
# Vytvoření zálohy
sqlite3 /var/www/autoreview-ai/database/autoreview.db ".backup '/backup/autoreview-$(date +%Y%m%d).db'"

# Automatická záloha (cron)
0 2 * * * sqlite3 /var/www/autoreview-ai/database/autoreview.db ".backup '/backup/autoreview-$(date +\%Y\%m\%d).db'"
```

### Obnovení ze zálohy

```bash
cp /backup/autoreview-20250103.db /var/www/autoreview-ai/database/autoreview.db
```

## Troubleshooting

### Aplikace nefunguje
1. Zkontrolovat PHP verzi: `php -v`
2. Zkontrolovat logy: `tail -f storage/logs/*.log`
3. Zkontrolovat oprávnění: `ls -la database/ storage/`

### Worker neběží
```bash
# Zkontrolovat status
sudo systemctl status autoreview-worker

# Restartovat
sudo systemctl restart autoreview-worker
```

### Webhook selhává
1. Ověřit veřejnou dostupnost: `curl https://your-domain.com/webhook/github`
2. Zkontrolovat webhook secret v `.env`
3. Zkontrolovat GitHub webhook delivery logs

## Aktualizace

```bash
cd /var/www/autoreview-ai

# Docker
git pull
docker-compose down
docker-compose build
docker-compose up -d

# Manuální
git pull
composer install --no-dev --optimize-autoloader
sudo systemctl restart apache2
sudo systemctl restart autoreview-worker
```
