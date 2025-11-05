# Quick Start - Testování aplikace

## ✅ Aplikace běží na: http://localhost:8000

## 📋 Checklist pro testování

### 1️⃣ GitHub OAuth Setup (NUTNÉ!)

Bez tohoto se nemůžeš přihlásit!

1. **Vytvoř OAuth App:**
   - Jdi na: https://github.com/settings/developers
   - Klikni "New OAuth App"
   - Vyplň:
     ```
     Application name: AutoReview AI Test
     Homepage URL: http://localhost:8000
     Authorization callback URL: http://localhost:8000/auth/github/callback
     ```
   - Klikni "Register application"

2. **Zkopíruj credentials:**
   - Client ID (např. `Iv1.a1b2c3d4e5f6g7h8`)
   - Client Secret (např. `a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0`)

3. **Aktualizuj .env:**
   ```bash
   # Edituj soubor .env
   nano .env

   # Změň tyto řádky:
   GITHUB_CLIENT_ID=tvůj_skutečný_client_id
   GITHUB_CLIENT_SECRET=tvůj_skutečný_client_secret
   GITHUB_REDIRECT_URI=http://localhost:8000/auth/github/callback
   ```

4. **Restartuj servery:**
   ```bash
   # Zastav všechny procesy
   pkill -f "php -S"
   pkill -f "queue-worker"

   # Spusť znovu
   php -S 0.0.0.0:8000 -t public &
   php scripts/queue-worker.php &
   ```

### 2️⃣ První test - Přihlášení

1. Otevři: http://localhost:8000
2. Klikni **"Sign in with GitHub"**
3. GitHub tě požádá o autorizaci → **Povolíš**
4. Měl bys být přesměrován na dashboard

**Kontrola:**
```bash
# Zkontroluj že se vytvořil uživatel
sqlite3 database/autoreview.db "SELECT id, username, email FROM users;"
```

### 3️⃣ Druhý test - Přidání repozitáře

1. Na dashboardu klikni **"Add Repository"**
2. Vyber testovací repozitář (doporučuji malý/testovací)
3. Klikni **"Add Repository"**

**Kontrola:**
```bash
# Zkontroluj repozitář v DB
sqlite3 database/autoreview.db "SELECT id, name, full_name, is_active FROM repositories;"

# Zkontroluj webhook na GitHubu
# Jdi na: https://github.com/[owner]/[repo]/settings/hooks
# Měl by tam být webhook na http://localhost:8000/webhook/github
```

### 4️⃣ Třetí test - Webhook (VYŽADUJE NGROK!)

⚠️ **PROBLÉM**: `localhost` není dostupný z internetu!

**Řešení - použij ngrok:**

```bash
# 1. Stáhni ngrok: https://ngrok.com/download
# 2. Spusť:
ngrok http 8000

# 3. Zkopíruj HTTPS URL (např. https://abc123.ngrok.io)

# 4. Aktualizuj webhook URL v GitHub repo settings:
#    https://abc123.ngrok.io/webhook/github

# 5. Aktualizuj .env:
APP_URL=https://abc123.ngrok.io
```

### 5️⃣ Čtvrtý test - Pull Request Review

⚠️ **NEBUDE FUNGOVAT** - nemáš Claude API klíč!

Můžeš vytvořit PR a sledovat co se děje:

1. **Vytvoř PR** v testovacím repozitáři
2. **Sleduj logy:**
   ```bash
   tail -f /tmp/autoreview-worker.log
   ```
3. **Zkontroluj webhook:**
   ```bash
   sqlite3 database/autoreview.db "SELECT * FROM webhook_logs ORDER BY created_at DESC LIMIT 1;"
   ```
4. **Zkontroluj job:**
   ```bash
   sqlite3 database/autoreview.db "SELECT id, type, status FROM jobs ORDER BY created_at DESC LIMIT 1;"
   ```

**Očekávaný výsledek:**
- ✅ Webhook přijatý
- ✅ Job vytvořený
- ❌ Review selže (chybí Claude API klíč)

## 🐛 Debugging

### Sleduj logy

```bash
# Web server log
tail -f /tmp/autoreview-web.log

# Worker log
tail -f /tmp/autoreview-worker.log

# Všechny PHP errory
tail -f /tmp/*.log
```

### Zkontroluj databázi

```bash
# Přehled všeho
sqlite3 database/autoreview.db <<EOF
SELECT 'Users' as table_name, COUNT(*) as count FROM users
UNION ALL SELECT 'Repositories', COUNT(*) FROM repositories
UNION ALL SELECT 'Pull Requests', COUNT(*) FROM pull_requests
UNION ALL SELECT 'Reviews', COUNT(*) FROM reviews
UNION ALL SELECT 'Jobs', COUNT(*) FROM jobs;
EOF
```

### Běžící procesy

```bash
ps aux | grep php | grep -v grep
```

### Zastavit vše

```bash
pkill -f "php -S"
pkill -f "queue-worker"
```

## ❌ Známé problémy

### 1. Claude API - NEBUDE FUNGOVAT

**Problém:** Aplikace používá Claude Messages API, ne Claude Code
**Řešení:** Buď:
- a) Získej Claude API klíč na https://console.anthropic.com/
- b) Nebo přepiš `ClaudeService.php` aby používal Claude Code CLI

### 2. Webhooks z localhostu

**Problém:** GitHub nemůže poslat webhook na localhost
**Řešení:** Použij ngrok (viz výše)

### 3. OAuth redirect po restartu

**Problém:** Session se ztratí po restartu serveru
**Řešení:** To je normální, přihlaš se znovu

## ✅ Co můžeš otestovat BEZ Claude API

1. ✅ GitHub OAuth přihlášení
2. ✅ Načtení seznamu repozitářů z GitHubu
3. ✅ Přidání repozitáře
4. ✅ Vytvoření webhooku
5. ✅ Příjem webhook událostí (s ngrok)
6. ✅ Vytvoření job v queue
7. ❌ Claude review (potřebuje API klíč)

## 📞 Když něco nefunguje

1. Zkontroluj logy: `tail -f /tmp/*.log`
2. Zkontroluj `.env` soubor
3. Zkontroluj běží-li servery: `ps aux | grep php`
4. Restartuj vše
5. Zkontroluj GitHub OAuth credentials jsou správné
