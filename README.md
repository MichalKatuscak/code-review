# AutoReview AI

Automatický nástroj pro code review pomocí Claude AI. Integrace s GitHub repozitáři pro automatické hodnocení pull requestů.

## Funkce

- **GitHub OAuth** - Přihlášení přes GitHub účet
- **Automatické review** - Claude AI analyzuje pull requesty automaticky
- **Webhook integrace** - Reaguje na události v GitHub repozitářích
- **Konfigurovatelné pravidla** - Nastavení cílových větví, úrovně detailu a vlastních instrukcí
- **Historie review** - Přehled všech provedených kontrol
- **Podpora privátních repozitářů** - Funguje s veřejnými i soukromými projekty

## Požadavky

- PHP 8.1+
- SQLite 3
- Composer
- GitHub účet
- Claude API klíč (Anthropic)

## Instalace

### 1. Lokální instalace

```bash
# Naklonovat repozitář
git clone https://github.com/your-username/autoreview-ai.git
cd autoreview-ai

# Nainstalovat závislosti
composer install

# Zkopírovat konfiguraci
cp .env.example .env

# Upravit .env s vašimi údaji
nano .env

# Inicializovat databázi
php scripts/init-db.php

# Spustit development server
php -S localhost:8000 -t public
```

### 2. Docker instalace

```bash
# Zkopírovat konfiguraci
cp .env.example .env

# Upravit .env s vašimi údaji
nano .env

# Spustit kontejnery
docker-compose up -d

# Aplikace běží na http://localhost:8000
```

## Konfigurace

### GitHub OAuth App

1. Jděte na GitHub Settings → Developer settings → OAuth Apps
2. Vytvořte novou OAuth App:
   - **Application name:** AutoReview AI
   - **Homepage URL:** `http://localhost:8000`
   - **Authorization callback URL:** `http://localhost:8000/auth/github/callback`
3. Zkopírujte Client ID a Client Secret do `.env`

### Claude API

1. Získejte API klíč na https://console.anthropic.com/
2. Vložte do `.env` jako `CLAUDE_API_KEY`

### Webhook Secret

```bash
# Vygenerovat náhodný webhook secret
openssl rand -hex 32
```

Vložte do `.env` jako `GITHUB_WEBHOOK_SECRET`

### Šifrovací klíč

```bash
# Vygenerovat šifrovací klíč
openssl rand -base64 32
```

Vložte do `.env` jako `ENCRYPTION_KEY`

## Spuštění

### Development

```bash
# Web server
php -S localhost:8000 -t public

# Queue worker (v samostatném terminálu)
php scripts/queue-worker.php
```

### Production (Docker)

```bash
docker-compose up -d
```

Web server běží na `http://localhost:8000`, queue worker běží automaticky jako samostatná služba.

## Použití

1. **Přihlaste se** pomocí GitHub OAuth na http://localhost:8001
2. **Přidejte repozitář** z vašeho GitHub účtu
3. **Nakonfigurujte pravidla** (cílové větve, úroveň detailu, vlastní instrukce)
4. **Vytvořte pull request** v repozitáři - AutoReview AI ho automaticky zkontroluje
5. **Zkontrolujte výsledky** v dashboardu nebo přímo v GitHub PR komentářích

## Testování

⚠️ **DŮLEŽITÉ**: Aplikace má unit a integrační testy, ale **NEBYLA end-to-end otestovaná** s reálným GitHubem a Claude API!

### Automatizované testy

```bash
# Spustit všechny testy
vendor/bin/phpunit tests/

# Očekávaný výsledek
# OK (11 tests, 40 assertions)
```

**Test Coverage:**
- ✅ Unit testy: Config, Models (User, Repository, PullRequest, Review, Job)
- ✅ Integrační testy: Kompletní workflow, Job queue, Retry logika
- ❌ End-to-end: GitHub OAuth, Webhooks, Claude API (NETESTOVÁNO)

### End-to-end testování

Pro skutečné testování s GitHubem viz **[docs/END_TO_END_TESTING.md](docs/END_TO_END_TESTING.md)**

**Před production deployment MUSÍTE:**
1. Nastavit reálné GitHub OAuth credentials
2. Získat Claude API klíč
3. Otestovat webhook handling (vyžaduje veřejnou URL nebo ngrok)
4. Ověřit celý flow: PR → Webhook → Queue → Claude → Comments

## Struktura projektu

```
autoreview-ai/
├── src/
│   ├── Config/          # Konfigurace a databáze
│   ├── Models/          # Databázové modely
│   ├── Controllers/     # HTTP controllery
│   ├── Services/        # Business logika
│   ├── Middleware/      # (Pro budoucí rozšíření)
│   └── Views/           # HTML šablony
├── public/              # Veřejné soubory
│   ├── css/            # Styly
│   ├── js/             # JavaScript
│   └── index.php       # Entry point
├── database/            # SQLite databáze
├── storage/             # Logs, cache, jobs
├── scripts/             # CLI skripty
├── tests/               # Testy (pro budoucí rozšíření)
├── .env.example         # Ukázková konfigurace
├── composer.json        # PHP závislosti
├── Dockerfile          # Docker konfigurace
└── docker-compose.yml   # Docker Compose
```

## API Endpoints

### Veřejné

- `GET /` - Landing page
- `GET /login` - Přihlašovací stránka
- `GET /auth/github` - GitHub OAuth redirect
- `GET /auth/github/callback` - GitHub OAuth callback
- `POST /webhook/github` - GitHub webhook handler

### Chráněné (vyžadují přihlášení)

- `GET /dashboard` - Dashboard
- `GET /repositories` - Seznam repozitářů
- `GET /repositories/create` - Přidat repozitář
- `GET /repositories/{id}` - Detail repozitáře
- `POST /repositories/{id}/update` - Aktualizovat nastavení
- `POST /repositories/{id}/delete` - Smazat repozitář
- `GET /reviews` - Historie review
- `GET /reviews/{id}` - Detail review
- `POST /reviews/trigger` - Manuální spuštění review

## Databázové schéma

- **users** - Uživatelé (GitHub účty)
- **repositories** - Připojené GitHub repozitáře
- **pull_requests** - Pull requesty
- **reviews** - Provedená hodnocení
- **review_comments** - Komentáře z review
- **jobs** - Fronta úloh
- **sessions** - Uživatelské relace
- **webhook_logs** - Log webhook událostí

## Bezpečnost

- GitHub access tokeny jsou šifrovány v databázi
- Session-based autentizace s HTTP-only cookies
- JWT podpora pro API
- Webhook signature verification
- Input validace
- SQL injection prevence (PDO prepared statements)

## Vývoj

```bash
# Nainstalovat dev dependencies
composer install

# Spustit testy
vendor/bin/phpunit tests/

# Spustit pouze unit testy
vendor/bin/phpunit tests/Unit/

# Spustit pouze integrační testy
vendor/bin/phpunit tests/Integration/

# Spustit aplikaci lokálně
php -S localhost:8001 -t public

# Spustit queue worker
php scripts/queue-worker.php
```

## Troubleshooting

### Databázové chyby
```bash
# Odstranit databázi a začít znovu
rm database/autoreview.db
php scripts/init-db.php
```

### Webhook nefunguje
- Zkontrolujte, že webhook URL je veřejně přístupná
- Ověřte webhook secret v `.env`
- Zkontrolujte logy: `tail -f storage/logs/*.log`

### Queue worker neběží
```bash
# Zkontrolovat běžící procesy
ps aux | grep queue-worker

# Spustit worker v debug módu
php scripts/queue-worker.php
```

## Licence

MIT License - viz LICENSE soubor

## Podpora

Pro dotazy a podporu vytvořte issue na GitHubu.

## Autor

Vytvořeno s pomocí Claude Code
