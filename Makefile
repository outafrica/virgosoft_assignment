# Makefile for Pimono Project Setup

# Variables
CERT_DIR = infra/traefik/certs
DOMAINS = pimono.local api.pimono.local
HOSTS_ENTRY = 127.0.0.1 pimono.local api.pimono.local

# Default target
.PHONY: all
all: setup

# Main setup target
.PHONY: setup
setup: install-mkcert regenerate-certs add-hosts create-network copy-env-files backend-dependencies start
	@echo "✅ Setup complete! Access your application at:"
	@echo "   Frontend: https://pimono.local"
	@echo "   Backend API: https://api.pimono.local"
	@echo "   Traefik Dashboard: http://localhost:8080"

# Install mkcert if not already installed
.PHONY: install-mkcert
install-mkcert:
	@echo "📦 Checking mkcert installation..."
	@if ! command -v mkcert &> /dev/null; then \
		echo "Installing mkcert..."; \
		if [ "$$(uname)" = "Darwin" ]; then \
			brew install mkcert; \
		elif [ "$$(uname)" = "Linux" ]; then \
			if command -v apt-get &> /dev/null; then \
				sudo apt update && sudo apt install -y libnss3-tools; \
				curl -JLO "https://dl.filippo.io/mkcert/latest?for=linux/amd64"; \
				chmod +x mkcert-*-linux-amd64; \
				sudo mv mkcert-*-linux-amd64 /usr/local/bin/mkcert; \
			else \
				echo "Please install mkcert manually"; \
				exit 1; \
			fi; \
		fi; \
	else \
		echo "✓ mkcert is already installed"; \
	fi

# Create SSL certificates
.PHONY: create-certs
create-certs:
	@echo "🔐 Creating SSL certificates..."
	@mkdir -p $(CERT_DIR)
	@mkcert -key-file $(CERT_DIR)/pimono.local.key \
		-cert-file $(CERT_DIR)/pimono.local.crt \
		"*.pimono.local" pimono.local \
		"api.pimono.local"
	@echo "✓ Certificates created"

# Install certificates to system
.PHONY: install-certs
install-certs:
	@echo "🔒 Installing certificates to system trust store..."
	@mkcert -install
	@echo "✓ Certificates installed"

# Add entries to hosts file
.PHONY: add-hosts
add-hosts:
	@echo "📝 Adding entries to /etc/hosts..."
	@if ! grep -q "pimono.local" /etc/hosts; then \
		echo "$(HOSTS_ENTRY)" | sudo tee -a /etc/hosts > /dev/null; \
		echo "✓ Host entries added"; \
	else \
		echo "✓ Host entries already exist"; \
	fi

# Create external docker network
.PHONY: create-network
create-network:
	@echo "🌐 Creating Docker network..."
	@docker network create shared-network 2>/dev/null || echo "✓ Network already exists"

# Copy environment files from examples if they don't exist
.PHONY: copy-env-files
copy-env-files:
	@echo "📄 Setting up environment files..."
	@for file in env/*.env.example; do \
		target=$$(echo $$file | sed 's/\.example$$//'); \
		if [ ! -f "$$target" ]; then \
			cp "$$file" "$$target"; \
			echo "✓ Created $$target from $$file"; \
		else \
			echo "✓ $$target already exists"; \
		fi; \
	done
	@if [ ! -f "backend/.env" ] && [ -f "backend/.env.example" ]; then \
		cp backend/.env.example backend/.env; \
		echo "✓ Created backend/.env from backend/.env.example"; \
	else \
		echo "✓ backend/.env already exists"; \
	fi
	@echo "✓ Environment files ready"

# Install backend dependencies locally before Docker starts
.PHONY: backend-dependencies
backend-dependencies:
	@echo "📦 Installing backend dependencies..."
	@if [ ! -d "backend/vendor" ]; then \
		if command -v composer &> /dev/null; then \
			cd backend && composer install --no-interaction --prefer-dist; \
		else \
			echo "⚠️  Composer not found locally, will install dependencies in Docker..."; \
		fi; \
	else \
		echo "✓ Backend vendor directory already exists"; \
	fi

# Start all services
.PHONY: start
start:
	@echo "🚀 Starting Docker services..."
	@docker compose up -d
	@echo "✓ All services started"
	@if [ ! -d "backend/vendor" ]; then \
		echo "📦 Installing PHP dependencies in Docker..."; \
		docker compose run --rm composer install; \
	fi
	@$(MAKE) cache-clear
	@$(MAKE) seed
	@$(MAKE) horizon-start

# Start Horizon queue worker
.PHONY: horizon-start
horizon-start:
	@echo "🌅 Starting Horizon queue worker..."
	@docker compose exec -d api php artisan horizon
	@echo "✓ Horizon started"

# Stop all services
.PHONY: stop
stop:
	@echo "⏹️  Stopping Docker services..."
	@$(MAKE) horizon-stop
	@docker compose down
	@echo "✓ All services stopped"

# Stop Horizon queue worker
.PHONY: horizon-stop
horizon-stop:
	@echo "🌅 Stopping Horizon queue worker..."
	@docker compose exec api php artisan horizon:terminate 2>/dev/null || true
	@echo "✓ Horizon stopped"

# Restart all services
.PHONY: restart
restart: stop start
	@echo "✓ All services restarted"

# View logs
.PHONY: logs
logs:
	@docker compose logs -f

# Clean up everything (containers, volumes, networks)
.PHONY: clean
clean:
	@echo "🧹 Cleaning up..."
	@docker compose down -v
	@docker network rm shared-network 2>/dev/null || true
	@echo "✓ Cleanup complete"

# Remove certificates
.PHONY: clean-certs
clean-certs:
	@echo "🗑️  Removing certificates..."
	@rm -rf $(CERT_DIR)/*.crt $(CERT_DIR)/*.key
	@echo "✓ Certificates removed"

# Regenerate certificates (clean, create new, and reinstall)
.PHONY: regenerate-certs
regenerate-certs:
	@echo "🔄 Regenerating SSL certificates..."
	@echo "Step 1: Removing old certificates..."
	@rm -rf $(CERT_DIR)/*.crt $(CERT_DIR)/*.key
	@echo "Step 2: Creating new certificates..."
	@mkdir -p $(CERT_DIR)
	@mkcert -key-file $(CERT_DIR)/pimono.local.key \
		-cert-file $(CERT_DIR)/pimono.local.crt \
		"*.pimono.local" pimono.local \
		"api.pimono.local"
	@echo "Step 3: Installing certificates to system trust store..."
	@mkcert -install
	@echo "✅ Certificates regenerated successfully!"
	@echo "   You may need to restart your Docker services with: make restart"

# Remove hosts entries
.PHONY: clean-hosts
clean-hosts:
	@echo "📝 Removing hosts entries..."
	@sudo sed -i.bak '/pimono.local/d' /etc/hosts
	@echo "✓ Host entries removed"

# Full cleanup (including certs and hosts)
.PHONY: clean-all
clean-all: clean clean-certs clean-hosts clean-env
	@echo "✓ Full cleanup complete"

# Show status of all services
.PHONY: status
status:
	@echo "📊 Service Status:"
	@docker compose ps

# Run composer install
.PHONY: composer-install
composer-install:
	@echo "📦 Installing PHP dependencies..."
	@docker compose run --rm composer install
	@echo "✓ PHP dependencies installed"

# Run npm install for frontend
.PHONY: npm-install
npm-install:
	@echo "📦 Installing Node dependencies..."
	@docker compose run --rm frontend npm install
	@echo "✓ Node dependencies installed"

# Run Laravel migrations
.PHONY: migrate
migrate:
	@echo "🗄️  Running database migrations..."
	@docker compose run --rm --entrypoint "php artisan migrate" artisan
	@echo "✓ Migrations complete"

# Seed database (with fresh migration)
.PHONY: seed
seed:
	@echo "🌱 Refreshing database and seeding..."
	@docker compose run --rm --entrypoint "php artisan migrate:fresh --seed" artisan
	@echo "✓ Database refreshed and seeded"

# Clear all Laravel caches
.PHONY: cache-clear
cache-clear:
	@echo "🧹 Clearing Laravel caches..."
	@docker compose run --rm --entrypoint "php artisan optimize:clear" artisan
	@echo "✓ Caches cleared"

# Generate Laravel application key
.PHONY: key-generate
key-generate:
	@echo "🔑 Generating application key..."
	@docker compose run --rm --entrypoint "php artisan key:generate" artisan
	@echo "✓ Application key generated"

# Restart Horizon queue worker
.PHONY: horizon-restart
horizon-restart:
	@echo "🔄 Restarting Horizon queue worker..."
	@$(MAKE) horizon-stop
	@sleep 2
	@$(MAKE) horizon-start
	@echo "✓ Horizon restarted"

# Check Horizon status
.PHONY: horizon-status
horizon-status:
	@echo "📊 Horizon Status:"
	@docker compose exec api php artisan horizon:status

# Initial setup for Laravel
.PHONY: laravel-setup
laravel-setup: composer-install key-generate migrate seed cache-clear
	@echo "✓ Laravel setup complete"

# Initial setup for frontend
.PHONY: frontend-setup
frontend-setup: npm-install
	@echo "✓ Frontend setup complete"

# Complete initial setup
.PHONY: init
init: setup laravel-setup frontend-setup
	@echo "🎉 Initial setup complete! Your application is ready."

# Clean environment files (remove copied files, keep examples)
.PHONY: clean-env
clean-env:
	@echo "🗑️  Removing environment files..."
	@for file in env/*.env.example; do \
		target=$$(echo $$file | sed 's/\.example$$//'); \
		if [ -f "$$target" ] && [ "$$target" != "$$file" ]; then \
			rm "$$target"; \
			echo "✓ Removed $$target"; \
		fi; \
	done
	@echo "✓ Environment files removed"

# Testing commands
.PHONY: test-restart
test-restart:
	@echo "🔄 Restarting testing environment for clean state..."
	@docker compose --profile testing down 2>/dev/null || true
	@docker compose --profile testing up -d test
	@echo "✓ Testing environment restarted"

.PHONY: test-setup
test-setup: test-restart
	@echo "🧪 Setting up testing environment..."
	@docker compose exec test php artisan migrate:fresh --seed --env=testing
	@echo "✓ Testing environment ready"

.PHONY: run-tests
run-tests: test-setup
	@echo "🧪 Running all tests..."
	@docker compose exec test php artisan test --env=testing
	@echo "✓ Tests completed"

.PHONY: test-concurrency
test-concurrency: test-setup
	@echo "🧪 Running concurrency tests..."
	@docker compose exec test php artisan test --group=concurrency --env=testing
	@echo "✓ Concurrency tests completed"

.PHONY: test-commission
test-commission: test-setup
	@echo "🧪 Running commission tests..."
	@docker compose exec test php artisan test --group=commission --env=testing
	@echo "✓ Commission tests completed"

.PHONY: test-visibility
test-visibility: test-setup
	@echo "🧪 Running visibility tests..."
	@docker compose exec test php artisan test --group=visibility --env=testing
	@echo "✓ Visibility tests completed"

.PHONY: test-security
test-security: test-setup
	@echo "🧪 Running security tests..."
	@docker compose exec test php artisan test --group=security --env=testing
	@echo "✓ Security tests completed"

.PHONY: test-broadcasting
test-broadcasting: test-setup
	@echo "🧪 Running broadcasting tests..."
	@docker compose exec test php artisan test --group=broadcasting --env=testing
	@echo "✓ Broadcasting tests completed"

.PHONY: test-integration
test-integration: test-setup
	@echo "🧪 Running integration tests..."
	@docker compose exec test php artisan test --group=integration --env=testing
	@echo "✓ Integration tests completed"

.PHONY: test-performance
test-performance: test-setup
	@echo "🧪 Running performance tests..."
	@docker compose exec test php artisan test --group=performance --env=testing
	@echo "✓ Performance tests completed"

.PHONY: test-throttling
test-throttling: test-setup
	@echo "🧪 Running throttling tests..."
	@docker compose exec test php artisan test --group=throttling --env=testing
	@echo "✓ Throttling tests completed"

.PHONY: test-rate-limiting
test-rate-limiting: test-setup
	@echo "🧪 Running rate limiting tests..."
	@docker compose exec test php artisan test --group=rate-limiting --env=testing
	@echo "✓ Rate limiting tests completed"

.PHONY: test-clean
test-clean:
	@echo "🧹 Cleaning up testing environment..."
	@docker compose --profile testing down
	@echo "✓ Testing environment cleaned"

# Help command
.PHONY: help
help:
	@echo "Pimono Project Makefile Commands:"
	@echo ""
	@echo "  make setup          - Complete setup (mkcert, hosts, env files, docker)"
	@echo "  make init           - Full initial setup including Laravel and frontend"
	@echo "  make start          - Start all Docker services"
	@echo "  make stop           - Stop all Docker services"
	@echo "  make restart        - Restart all Docker services"
	@echo "  make status         - Show status of all services"
	@echo "  make logs           - View logs (follow mode)"
	@echo ""
	@echo "  make copy-env-files - Copy environment files from examples"
	@echo "  make composer-install - Install PHP dependencies"
	@echo "  make npm-install    - Install Node dependencies"
	@echo "  make migrate        - Run database migrations"
	@echo "  make seed           - Seed the database"
	@echo "  make cache-clear    - Clear all Laravel caches"
	@echo ""
	@echo "  make horizon-start  - Start Horizon queue worker"
	@echo "  make horizon-stop   - Stop Horizon queue worker"
	@echo "  make horizon-restart - Restart Horizon queue worker"
	@echo "  make horizon-status - Check Horizon status"
	@echo ""
	@echo "Testing Commands:"
	@echo "  make run-tests      - Run all tests (with clean restart)"
	@echo "  make test-restart   - Restart testing environment only"
	@echo "  make test-concurrency - Run concurrency tests"
	@echo "  make test-commission - Run commission tests"
	@echo "  make test-visibility - Run visibility tests"
	@echo "  make test-security  - Run security tests"
	@echo "  make test-broadcasting - Run broadcasting tests"
	@echo "  make test-integration - Run integration tests"
	@echo "  make test-performance - Run performance tests"
	@echo "  make test-throttling - Run throttling tests"
	@echo "  make test-rate-limiting - Run rate limiting tests"
	@echo "  make test-clean     - Clean up testing environment"
	@echo ""
	@echo "  make regenerate-certs - Delete and regenerate SSL certificates"
	@echo "  make clean          - Stop and remove containers/volumes"
	@echo "  make clean-env      - Remove environment files (keep examples)"
	@echo "  make clean-all      - Full cleanup including certs, hosts, and env files"
	@echo "  make help           - Show this help message"