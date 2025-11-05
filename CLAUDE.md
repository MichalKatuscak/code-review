# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

AutoReview AI is a SaaS web application for automated code review using Claude Code. The application integrates with GitHub repositories and automatically performs code reviews when pull requests are created.

See `docs/ZADANI.md` for the complete project specification (in Czech).

## High-Level Architecture

The system consists of three main components:

1. **Backend** - Handles GitHub webhooks, manages job queue, runs Claude Code in headless mode
2. **Frontend** - User dashboard for repository management, review history, and configuration
3. **Integration Layer** - GitHub OAuth, webhook processing, and API communication

### Data Flow

```
GitHub PR Created → Webhook → Job Queue → Claude Runner (Headless) → GitHub API (Comments)
                                    ↓
User Dashboard ← REST API ← Database (review history, configs, tokens)
```

### Key Components

- **GitHub Webhook Handler** - Receives and processes GitHub events (PR creation, updates)
- **Job Queue** - Asynchronous processing of code review tasks (Bull/Celery)
- **Claude Code Runner** - Executes Claude Code in headless mode to analyze diffs
- **Repository Manager** - CRUD operations for repository configurations and rules
- **Authentication** - GitHub OAuth flow and JWT token management

## Technology Stack

### Backend (Implemented)
- **PHP 8.1+** with custom MVC architecture
- **SQLite** for persistent storage
- **Custom job queue** implementation using SQLite
- **PSR-4 autoloading** via Composer

### Frontend (Implemented)
- **Vanilla PHP templates** with clean layout system
- **Custom CSS** with modern, responsive design
- **Vanilla JavaScript** for interactivity

### Infrastructure
- Docker containerization
- Apache web server
- SQLite database

## Common Development Commands

### Setup and Installation
```bash
# Install dependencies
composer install

# Initialize database
php scripts/init-db.php

# Copy environment configuration
cp .env.example .env
```

### Running the Application

**Development:**
```bash
# Start web server
php -S localhost:8000 -t public

# Start queue worker (in separate terminal)
php scripts/queue-worker.php
```

**Production (Docker):**
```bash
# Build and start containers
docker-compose up -d

# View logs
docker-compose logs -f

# Stop containers
docker-compose down
```

### Database Operations
```bash
# Reset database
rm database/autoreview.db && php scripts/init-db.php

# Access database directly
sqlite3 database/autoreview.db
```

## Project Structure

```
src/
├── Config/              # Configuration and database connection
│   ├── Config.php      # Environment config loader
│   └── Database.php    # SQLite PDO wrapper
├── Models/             # Database models (Active Record pattern)
│   ├── Model.php       # Base model class
│   ├── User.php        # User model with encryption
│   ├── Repository.php  # GitHub repository model
│   ├── PullRequest.php # PR model
│   ├── Review.php      # Review model
│   ├── ReviewComment.php
│   └── Job.php         # Job queue model
├── Controllers/        # HTTP request handlers
│   ├── Controller.php  # Base controller
│   ├── AuthController.php
│   ├── DashboardController.php
│   ├── RepositoryController.php
│   ├── ReviewController.php
│   └── WebhookController.php
├── Services/           # Business logic
│   ├── AuthService.php      # JWT and session management
│   ├── GitHubService.php    # GitHub API wrapper
│   ├── ClaudeService.php    # Claude API integration
│   └── QueueService.php     # Job queue processor
├── Views/              # PHP templates
│   ├── layout.php      # Main layout template
│   ├── auth/
│   ├── dashboard/
│   ├── repositories/
│   └── reviews/
└── Router.php          # URL routing

## Important Considerations

### Security
- Encrypt GitHub tokens in database
- Implement rate limiting on API endpoints
- Validate all inputs
- Run Claude Code in sandboxed environment
- Enable audit logging for all GitHub API interactions

### Claude Code Integration
- Uses Claude API (Messages API) via `ClaudeService` (src/Services/ClaudeService.php:35)
- Processes PR diffs and generates structured JSON review comments
- Supports custom instructions per repository via `custom_instructions` field
- Three review detail levels: low (critical only), medium (balanced), high (detailed)
- Comments parsed and stored in `review_comments` table with severity levels

### GitHub Integration
- Uses OAuth for authentication (see `AuthController` src/Controllers/AuthController.php:13)
- Access tokens encrypted in database using AES-256-CBC (src/Models/User.php:24)
- Webhooks verified using HMAC SHA-256 signature (src/Services/GitHubService.php:86)
- Supports private and public repositories
- Webhook handler in `WebhookController` (src/Controllers/WebhookController.php:13)
- Comments posted as issue comments for simplicity (src/Services/QueueService.php:77)

### Architecture Patterns

**Active Record Pattern:**
- All models extend base `Model` class (src/Models/Model.php:7)
- Provides CRUD operations: `find()`, `findBy()`, `where()`, `save()`, `delete()`
- Example: `User::find(1)` or `Repository::where('user_id', $userId)`

**Job Queue System:**
- SQLite-based queue in `jobs` table
- Worker script polls for pending jobs (scripts/queue-worker.php:19)
- Supports retry logic with configurable max attempts
- Job types: `review_pr`, `webhook_event`

**Router:**
- Simple regex-based router (src/Router.php:7)
- Supports named parameters: `/repositories/{id}`
- Maps HTTP methods and paths to controller actions

**View Rendering:**
- PHP templates with output buffering
- Layout system via `layout.php` (src/Views/layout.php:1)
- Controllers use `render()` method to load views with data

### Database Schema
- See `database/schema.sql` for complete schema
- Foreign keys enabled for referential integrity
- Indexes on frequently queried columns
- Automatic timestamps (created_at, updated_at)
