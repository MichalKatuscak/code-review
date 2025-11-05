# End-to-End Testing Guide

⚠️ **DŮLEŽITÉ**: Aplikace zatím NEBYLA otestována end-to-end s reálným GitHubem a Claude API!

## Co bylo otestováno

✅ Unit testy modelů a služeb
✅ Integrační testy databáze a job queue
✅ HTTP routes a základní flow
✅ Routing a session management

## Co NEBYLO otestováno

❌ Skutečné GitHub OAuth přihlášení
❌ Reálné volání GitHub API (repositories, PRs, webhooks)
❌ Claude API volání s reálným API klíčem
❌ Webhook handling s reálnými GitHub událostmi
❌ Kompletní flow: PR → Review → Comments

## Jak provést end-to-end test

### Krok 1: Nastavení GitHub OAuth App

1. Jděte na https://github.com/settings/developers
2. Klikněte na "New OAuth App"
3. Vyplňte:
   ```
   Application name: AutoReview AI (Testing)
   Homepage URL: http://localhost:8001
   Authorization callback URL: http://localhost:8001/auth/github/callback
   ```
4. Zkopírujte Client ID a Client Secret do `.env`:
   ```bash
   GITHUB_CLIENT_ID=your_real_client_id
   GITHUB_CLIENT_SECRET=your_real_client_secret
   GITHUB_REDIRECT_URI=http://localhost:8001/auth/github/callback
   ```

### Krok 2: Nastavení Claude API

1. Získejte API klíč na https://console.anthropic.com/
2. Vložte do `.env`:
   ```bash
   CLAUDE_API_KEY=sk-ant-api03-...
   ```

### Krok 3: Test GitHub OAuth

```bash
# Spusťte server
php -S localhost:8001 -t public

# V prohlížeči otevřete
http://localhost:8001/

# Klikněte na "Sign in with GitHub"
# Měli byste být přesměrováni na GitHub
# Po autorizaci zpět na dashboard
```

**Očekávaný výsledek:**
- Přesměrování na GitHub
- Autorizační stránka
- Přesměrování zpět na /dashboard
- Uživatel vytvořen v databázi

**Kontrola:**
```bash
sqlite3 database/autoreview.db "SELECT id, username, email FROM users;"
```

### Krok 4: Test přidání repozitáře

1. V dashboardu klikněte na "Add Repository"
2. Vyberte testovací repozitář
3. Klikněte "Add Repository"

**Očekávaný výsledek:**
- Repozitář přidán do databáze
- Webhook vytvořen na GitHub (zkontrolujte v Settings → Webhooks)

**Kontrola:**
```bash
sqlite3 database/autoreview.db "SELECT name, full_name, webhook_id FROM repositories;"
```

### Krok 5: Test webhook (vyžaduje veřejnou URL)

⚠️ **Problém**: Localhost není veřejně přístupný pro GitHub webhooky!

**Řešení A: Použijte ngrok**
```bash
# Instalace ngrok
# https://ngrok.com/download

# Spusťte ngrok
ngrok http 8001

# Zkopírujte HTTPS URL (např. https://abc123.ngrok.io)
# Aktualizujte webhook URL v GitHub repo settings
# Nastavte v .env:
APP_URL=https://abc123.ngrok.io
```

**Řešení B: Nasaďte na server s veřejnou IP**

### Krok 6: Test celého flow

1. **Vytvořte pull request** v testovacím repozitáři
2. **Zkontrolujte webhook log**:
   ```bash
   sqlite3 database/autoreview.db "SELECT * FROM webhook_logs ORDER BY created_at DESC LIMIT 1;"
   ```
3. **Spusťte queue worker**:
   ```bash
   php scripts/queue-worker.php
   ```
4. **Sledujte logy**:
   ```bash
   tail -f storage/logs/*.log
   ```
5. **Zkontrolujte job**:
   ```bash
   sqlite3 database/autoreview.db "SELECT id, type, status FROM jobs ORDER BY created_at DESC LIMIT 5;"
   ```
6. **Zkontrolujte review**:
   ```bash
   sqlite3 database/autoreview.db "SELECT * FROM reviews ORDER BY created_at DESC LIMIT 1;"
   ```
7. **Zkontrolujte GitHub PR** - měly by tam být komentáře od Claude

## Test Checklist

Než můžete prohlásit aplikaci za production-ready, musíte otestovat:

- [ ] GitHub OAuth přihlášení funguje
- [ ] Seznam repozitářů se načítá z GitHub
- [ ] Repozitář lze přidat a webhook se vytvoří
- [ ] Webhook přijímá události z GitHub
- [ ] Job queue zpracovává úlohy
- [ ] Claude API volání funguje (s reálným klíčem)
- [ ] Review komentáře se ukládají do DB
- [ ] Komentáře se postují zpět do GitHub PR
- [ ] Retry logika funguje při selhání
- [ ] Chybové stavy jsou správně ošetřeny

## Známé problémy a potřebné úpravy

### 1. Claude API integrace

**Problém**: `ClaudeService.php` používá placeholder implementaci

**Potřebná úprava**:
```php
// src/Services/ClaudeService.php:35
// Současná implementace volá Claude Messages API
// ALE neověřeno s reálným API klíčem!
```

**Test**:
```bash
php -r "
require 'vendor/autoload.php';
use App\Services\ClaudeService;
use App\Config\Config;

Config::load();

// TODO: Test s reálným diff obsahem
"
```

### 2. GitHub API rate limiting

**Problém**: Žádné ošetření rate limitů

**Potřebná úprava**: Přidat retry s exponential backoff v `GitHubService.php`

### 3. Webhook signature verification

**Status**: Implementováno, ale **netestováno**

**Test**:
```bash
# Simulujte webhook s podpisem
curl -X POST http://localhost:8001/webhook/github \
  -H "X-Hub-Signature-256: sha256=..." \
  -H "X-GitHub-Event: pull_request" \
  -d '{"action":"opened",...}'
```

### 4. Error handling v Queue Worker

**Problém**: Worker může crashnout při neošetřených výjimkách

**Test**: Vytvořte job s nevalidními daty a sledujte chování

## Debugging

### Zapněte debug výstup

V `.env`:
```bash
APP_DEBUG=true
```

### Sledujte všechny logy

```bash
# Terminal 1: Web server
php -S localhost:8001 -t public

# Terminal 2: Queue worker s verbose výstupem
php scripts/queue-worker.php

# Terminal 3: Logs
tail -f storage/logs/*.log
```

### Databázové dotazy

```bash
# Sledování všech aktivit
sqlite3 database/autoreview.db <<EOF
SELECT 'Users:' as type, COUNT(*) as count FROM users
UNION ALL
SELECT 'Repos:', COUNT(*) FROM repositories
UNION ALL
SELECT 'PRs:', COUNT(*) FROM pull_requests
UNION ALL
SELECT 'Reviews:', COUNT(*) FROM reviews
UNION ALL
SELECT 'Jobs:', COUNT(*) FROM jobs;
EOF
```

## Doporučení

1. **Začněte s testovacím repozitářem**: Vytvořte malý test repo s jednoduchým PR
2. **Postupujte krok za krokem**: Netestujte vše najednou
3. **Logujte vše**: Přidejte `error_log()` na kritická místa
4. **Používejte ngrok**: Pro webhook testování lokálně
5. **Mějte reálný Claude API klíč**: Bez něj aplikace nemůže fungovat

## Závěr

⚠️ **Aplikace je připravená k testování, ale NENÍ production-ready dokud:**
- Neotestujete skutečné GitHub OAuth
- Neotestujete webhook handling s reálnými událostmi
- Neověříte Claude API volání
- Neopravíte problémy objevené během testování

**Odhadovaný čas pro kompletní E2E testování: 2-4 hodiny**
