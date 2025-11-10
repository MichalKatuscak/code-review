#!/bin/bash
# Deployment script for code-review.webovahlidka.cz
# Usage: ./deploy.sh

set -e

echo "🚀 AutoReview AI - Production Deployment"
echo "========================================="
echo ""

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check if .env exists
if [ ! -f .env ]; then
    echo -e "${RED}❌ Error: .env file not found!${NC}"
    echo "Please copy .env.example to .env and configure it:"
    echo "  cp .env.example .env"
    echo "  nano .env"
    exit 1
fi

# Check required env variables
source .env
if [ -z "$GITHUB_CLIENT_ID" ] || [ "$GITHUB_CLIENT_ID" == "your_github_client_id" ]; then
    echo -e "${RED}❌ Error: GITHUB_CLIENT_ID not configured in .env${NC}"
    exit 1
fi

if [ -z "$CLAUDE_API_KEY" ] || [ "$CLAUDE_API_KEY" == "sk-ant-api03-your-claude-api-key" ]; then
    echo -e "${YELLOW}⚠️  Warning: CLAUDE_API_KEY not configured - reviews will not work${NC}"
fi

echo "✅ Configuration check passed"
echo ""

# Create necessary directories
echo "📁 Creating directories..."
mkdir -p database storage/logs
chmod 777 database storage

# Initialize database if it doesn't exist
if [ ! -f database/autoreview.db ]; then
    echo "🗄️  Initializing database..."
    php scripts/init-db.php
    echo "✅ Database initialized"
else
    echo "ℹ️  Database already exists, skipping initialization"
fi

# Check if Docker is available
if command -v docker-compose &> /dev/null; then
    echo ""
    echo "🐳 Docker detected - starting containers..."
    docker-compose down
    docker-compose up -d --build

    echo ""
    echo "✅ Deployment complete!"
    echo ""
    echo "📊 Service status:"
    docker-compose ps

    echo ""
    echo "📝 View logs:"
    echo "  docker-compose logs -f"

else
    echo ""
    echo -e "${YELLOW}⚠️  Docker not found - starting manual deployment${NC}"
    echo ""

    # Check if PHP is available
    if ! command -v php &> /dev/null; then
        echo -e "${RED}❌ Error: PHP not found!${NC}"
        exit 1
    fi

    # Start PHP development server in background
    echo "🌐 Starting web server on port 8000..."
    php -S 0.0.0.0:8000 -t public > storage/logs/php-server.log 2>&1 &
    WEB_PID=$!
    echo "  PID: $WEB_PID"

    # Start queue worker in background
    echo "⚙️  Starting queue worker..."
    php scripts/queue-worker.php > storage/logs/queue-worker.log 2>&1 &
    WORKER_PID=$!
    echo "  PID: $WORKER_PID"

    # Save PIDs
    echo $WEB_PID > storage/web.pid
    echo $WORKER_PID > storage/worker.pid

    echo ""
    echo "✅ Services started!"
    echo ""
    echo "📝 Process IDs saved to:"
    echo "  Web server: storage/web.pid"
    echo "  Queue worker: storage/worker.pid"
    echo ""
    echo "🛑 To stop services:"
    echo "  kill \$(cat storage/web.pid storage/worker.pid)"
fi

echo ""
echo "🌐 Application URLs:"
echo "  Local: http://localhost:8000"
echo "  Production: $APP_URL"
echo ""
echo "📋 Next steps:"
echo "1. Configure nginx reverse proxy (see nginx-config.conf)"
echo "2. Setup SSL with certbot"
echo "3. Update GitHub OAuth App callback URL"
echo "4. Login and add repositories"
echo ""
echo "📖 Full deployment guide: PRODUCTION_CHECKLIST.md"
