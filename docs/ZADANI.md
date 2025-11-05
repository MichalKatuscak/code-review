# Zadání projektu: AutoReview AI - Automatický Code Review nástroj

## 🎯 Přehled projektu

Vytvoření webové aplikace pro automatické code review pomocí Claude Code. Aplikace bude fungovat jako SaaS nástroj, který se integruje s GitHub repozitáři a automaticky provádí code review při vytvoření pull requestů.

## 📋 Hlavní funkcionality

### 1. Integrace s GitHub
- **OAuth autentizace** přes GitHub
- Přístup k **privátním i veřejným repozitářům**
- Využití GitHub Apps nebo Personal Access Tokens
- Webhook listener pro GitHub události

### 2. Správa repozitářů
- Dashboard se seznamem propojených repozitářů
- Možnost přidat/odebrat repozitáře
- Nastavení pravidel pro jednotlivé repozitáře:
    - Cílové větve (master, main, develop...)
    - Typy událostí (nový PR, update PR, komentáře)
    - Úroveň detailu review
    - Vlastní instrukce pro Claude

### 3. Automatické code review
- Detekce nových pull requestů
- Spuštění Claude Code v headless režimu na serveru
- Zpracování diff změn
- Generování review komentářů
- Odeslání komentářů zpět do GitHub PR

### 4. Uživatelské rozhraní
- Přehledný dashboard s metrikami
- Historie provedených review
- Správa nastavení a pravidel
- Monitoring aktivních úloh
- Notifikace o stavu review

## 🛠 Technické požadavky

### Backend
**Doporučený stack:**
- **Node.js** (Express/Fastify) nebo **Python** (FastAPI/Django)
- **PostgreSQL** databáze
- **Redis** pro queue management
- **Bull/Celery** pro background jobs

**Klíčové komponenty:**
```
- GitHub webhook handler
- Job queue pro zpracování PR
- Claude Code runner (headless režim)
- API endpoints pro frontend
- Autentizace a autorizace (JWT)
```

### Frontend
**Doporučený stack:**
- **React** nebo **Vue.js**
- **TypeScript**
- **TailwindCSS** nebo **Material-UI**
- **Redux/Zustand** nebo **Pinia** pro state management

**Hlavní stránky:**
```
- Landing page
- Login/Register
- Dashboard
- Repository management
- Settings & Configuration
- Review history
- Billing (pro budoucí monetizaci)
```

### Infrastruktura
- **Docker** kontejnerizace
- **GitHub Actions** pro CI/CD
- Deployment na SSH
- **SSL certifikát** (Let's Encrypt)

## 📐 Design požadavky

### UI/UX principy
- Čistý, moderní design (inspirace: Vercel, Linear, Stripe)
- Dark/Light mode
- Responzivní design (desktop priorita, mobile friendly)
- Intuitivní onboarding flow

### Klíčové obrazovky

**1. Dashboard**
- Přehled aktivních repozitářů
- Statistiky (počet review, úspory času)
- Poslední aktivity
- Quick actions

**2. Repository Detail**
- Nastavení pravidel
- Historie review pro repozitář
- Aktivní PR čekající na review
- Konfigurace Claude instrukcí

**3. Review Detail**
- Zobrazení konkrétního review
- Diff kódu s komentáři
- Možnost manuální úpravy před odesláním
- Re-run funkce

## 🔄 User Flow

1. **Registrace/Login**
    - GitHub OAuth
    - Vytvoření účtu

2. **Onboarding**
    - Autorizace GitHub přístupu
    - Výběr repozitářů
    - Nastavení základních pravidel

3. **Automatický proces**
    - Developer vytvoří PR
    - Webhook spustí review proces
    - Claude Code analyzuje změny
    - Komentáře se odešlou do PR
    - Notifikace uživateli

## 🏗 Architektura systému

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   GitHub    │────▶│  Webhook    │────▶│  Job Queue  │
└─────────────┘     │   Handler   │     └─────────────┘
                    └─────────────┘             │
                                               ▼
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   Frontend  │────▶│   REST API  │────▶│  Database   │
└─────────────┘     └─────────────┘     └─────────────┘
                                               ▲
                                               │
                    ┌─────────────┐     ┌─────────────┐
                    │Claude Runner│────▶│   GitHub    │
                    │  (Headless) │     │     API     │
                    └─────────────┘     └─────────────┘
```

## 🔐 Bezpečnost

- Šifrování GitHub tokenů
- Rate limiting
- Input validace
- CORS policy
- Audit logging
- Sandbox prostředí pro Claude Code

## 📊 MVP Funkcionalita

**Fáze 1 - Core (4-6 týdnů)**
- GitHub integrace
- Základní UI
- Manuální spuštění review
- Claude Code integrace

**Fáze 2 - Automation (2-3 týdny)**
- Webhook handling
- Automatické review
- Job queue
- Notifikace

**Fáze 3 - Polish (2-3 týdny)**
- Vylepšené UI/UX
- Statistiky a metriky
- Pokročilá nastavení
- Optimalizace výkonu

## 💰 Rozpočet a časový odhad

**Celková doba:** 8-12 týdnů
**Tým:**
- 1 Full-stack developer
- 1 UI/UX designer
- 1 DevOps (částečný úvazek)

## 🚀 Deliverables

1. Funkční webová aplikace
2. Dokumentace API
3. Uživatelská dokumentace
4. Deployment návod
5. Source code s testy
6. CI/CD pipeline

## 📝 Poznámky pro realizační tým

- Prioritizovat spolehlivost a bezpečnost
- Připravit architekturu pro škálování
- Logovat vše pro debugging
- Implementovat graceful error handling
- Připravit možnost budoucí monetizace (pricing tiers)

---

**Kontakt pro dotazy:** [Doplňte kontakt]
**Deadline pro nabídky:** [Doplňte datum]
**Rozpočet:** [Doplňte rozpočet nebo rozmezí]