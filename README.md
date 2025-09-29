# Pimono Take Away Assessment

Take away assessment task

## Tech Stack

- **Backend**: Laravel PHP Framework with PHP 8.4
- **Frontend**: Vue 3 with TypeScript and Vite
- **Database**: PostgreSQL 15
- **Cache/Queue**: Redis
- **Web Server**: Nginx
- **Reverse Proxy**: Traefik with SSL/TLS
- **Queue Management**: Laravel Horizon
- **Containerization**: Docker & Docker Compose

## Prerequisites

Before you begin, ensure you have the following installed on your system:

- **Docker** (version 20.10 or higher)
- **Docker Compose** (version 2.0 or higher)
- **Make** (for using the Makefile commands)
- **Git**

### Operating System Requirements

- **macOS**: 10.15 or higher
- **Linux**: Ubuntu 20.04+ / Debian 10+ / CentOS 8+
- **Windows**: WSL2 with Ubuntu (Windows 10 version 2004+ or Windows 11)

## Configuration

### Environment Files

Before running the setup, you need to configure your credentials:

**⚠️ Required Setup:**

1. **Get Pusher credentials** from [pusher.com](https://pusher.com) (free account available)
2. **Copy environment files:**

```bash
# Quick copy all environment files
make copy-env-files
```

3. **Update Pusher credentials** in both:
   - `env/backend.env` - Set PUSHER_APP_ID, PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_CLUSTER
   - `env/frontend.env` - Set VITE_PUSHER_APP_ID, VITE_PUSHER_APP_KEY, VITE_PUSHER_APP_SECRET, VITE_PUSHER_APP_CLUSTER

## Installation

### Quick Start (Recommended)

The easiest way to get started is using the provided Makefile:

```bash
# Clone the repository
git clone <repository-url> pimono_assignment
cd pimono_assignment

# Run the complete setup (this will install everything needed)
make setup
```

This command will:

1. Install mkcert (if not already installed)
2. Generate SSL certificates for local development
3. Add required entries to your `/etc/hosts` file
4. Create Docker networks
5. Copy environment files from examples (if not already present)
6. Start all Docker services

### Manual Installation

If you prefer to set up manually or the Make command doesn't work:

#### 1. Install mkcert

**macOS:**

```bash
brew install mkcert
```

**Linux:**

```bash
curl -JLO "https://dl.filippo.io/mkcert/latest?for=linux/amd64"
chmod +x mkcert-*-linux-amd64
sudo mv mkcert-*-linux-amd64 /usr/local/bin/mkcert
```

#### 2. Generate SSL Certificates

```bash
# Create certificate directory
mkdir -p infra/docker/traefik/certs

# Generate certificates
mkcert -key-file infra/docker/traefik/certs/pimono.local.key \
       -cert-file infra/docker/traefik/certs/pimono.local.crt \
       "*.pimono.local" pimono.local api.pimono.local

# Install certificates to system
mkcert -install
```

#### 3. Configure Hosts File

Add the following entries to your `/etc/hosts` file:

```bash
sudo echo "127.0.0.1 pimono.local api.pimono.local" >> /etc/hosts
```

#### 4. Create Docker Network

```bash
docker network create shared-network
```

#### 5. Start Services

```bash
docker-compose up -d
```

### Database Setup

After the services are running, initialize the database:

```bash
# Generate Laravel application key
make key-generate

# Run database migrations
make migrate

# Seed the database (optional)
make seed
```

### Install Dependencies

```bash
# Install PHP dependencies
make composer-install

# Install Node.js dependencies
make npm-install
```

## Usage

### Starting the Application

```bash
# Start all services
make start

# Or using docker-compose directly
docker-compose up -d
```

### Accessing the Application

Once all services are running, you can access:

- **Frontend**: https://pimono.local
- **Backend API**: https://api.pimono.local
- **Traefik Dashboard**: http://localhost:8080

### Stopping the Application

```bash
# Stop all services
make stop

# Or using docker-compose directly
docker-compose down
```

## Available Make Commands

### Core Setup Commands

| Command        | Description                                                |
| -------------- | ---------------------------------------------------------- |
| `make setup`   | Complete initial setup (mkcert, hosts, env files, docker)  |
| `make init`    | Full project initialization including Laravel and frontend |
| `make start`   | Start all Docker services                                  |
| `make stop`    | Stop all Docker services                                   |
| `make restart` | Restart all Docker services                                |
| `make status`  | Show status of all services                                |
| `make logs`    | View service logs (follow mode)                            |

### Development Commands

| Command                 | Description                          |
| ----------------------- | ------------------------------------ |
| `make copy-env-files`   | Copy environment files from examples |
| `make composer-install` | Install PHP dependencies             |
| `make npm-install`      | Install Node.js dependencies         |
| `make migrate`          | Run database migrations              |
| `make seed`             | Seed the database                    |
| `make cache-clear`      | Clear all Laravel caches             |
| `make key-generate`     | Generate Laravel application key     |

### Testing Commands

| Command                   | Description                           |
| ------------------------- | ------------------------------------- |
| `make run-tests`          | Run all tests with clean environment  |
| `make test-restart`       | Restart testing environment only      |
| `make test-concurrency`   | Run high concurrency tests            |
| `make test-commission`    | Run commission calculation tests      |
| `make test-visibility`    | Run transaction visibility tests      |
| `make test-security`      | Run API security and validation tests |
| `make test-broadcasting`  | Run real-time broadcasting tests      |
| `make test-integration`   | Run end-to-end integration tests      |
| `make test-performance`   | Run performance and scalability tests |
| `make test-throttling`    | Run transaction throttling tests      |
| `make test-rate-limiting` | Run rate limiting tests               |
| `make test-clean`         | Clean up testing environment          |

### Cleanup Commands

| Command          | Description                                               |
| ---------------- | --------------------------------------------------------- |
| `make clean`     | Stop and remove containers/volumes                        |
| `make clean-env` | Remove environment files (keep examples)                  |
| `make clean-all` | Full cleanup including certificates, hosts, and env files |
| `make help`      | Show all available commands                               |

## Docker Services

The application consists of the following services:

- **backend**: PHP-FPM 8.4 running Laravel
- **frontend**: Node.js running Vue.js development server
- **nginx**: Web server for serving static files and proxying to PHP
- **postgres**: PostgreSQL 15 database
- **redis**: Redis cache and queue backend
- **traefik**: Reverse proxy with SSL termination
- **horizon**: Laravel Horizon for queue management
- **composer**: PHP dependency management
- **artisan**: Laravel CLI commands

## Testing

### Backend Tests

The application includes comprehensive test suites covering all critical business logic and technical requirements. Each test runs in a clean, isolated environment.

#### Running All Tests

```bash
# Run complete test suite with clean environment
make run-tests
```

#### Running Specific Test Groups

```bash
# High concurrency and race condition tests
make test-concurrency

# Commission calculation and atomic transaction tests
make test-commission

# Transaction visibility rules (sender vs recipient)
make test-visibility

# API security and validation tests
make test-security

# Real-time broadcasting tests (Pusher integration)
make test-broadcasting

# End-to-end integration tests
make test-integration

# Performance and scalability tests
make test-performance

# Transaction throttling and abuse prevention tests
make test-throttling

# Rate limiting tests
make test-rate-limiting
```

#### Test Management Commands

```bash
# Restart testing environment only (for debugging)
make test-restart

# Clean up testing environment
make test-clean
```

#### Test Coverage Areas

- **🔐 High Concurrency**: Database locking, race conditions, balance integrity
- **💰 Commission Logic**: 1.5% commission calculations, atomic transactions
- **👀 Business Rules**: Sender sees all transactions, recipient sees only successful
- **🛡️ Security**: Authentication, validation, authorization, input sanitization
- **📡 Real-time**: Pusher event broadcasting, channel targeting
- **🔄 Integration**: Complete transfer workflows, API endpoint compliance
- **⚡ Performance**: Large dataset handling, pagination, query optimization
- **🚫 Throttling**: Rate limiting, abuse prevention, duplicate transaction blocking

Each test automatically:

- Restarts Docker containers for clean state
- Runs fresh database migrations and seeding
- Uses isolated `.env.testing` configuration
- Ensures reproducible results

#### Test Environment Configuration

The testing environment uses separate configuration files:

- `env/backend.env.testing` - Testing environment variables
- Docker profile `testing` for isolated containers
- Dedicated test database to prevent data conflicts
- Fresh migrations run before each test group

### Frontend Tests

Frontend test coverage was not implemented in this project. The focus was placed on comprehensive backend testing to ensure business logic reliability and API functionality.

## Troubleshooting

### Common Issues

1. **Port conflicts**: If you get port binding errors, ensure no other services are using ports 80, 443, 5173, 5432, 6379, or 8080.

2. **Permission issues**: If you encounter permission errors, ensure Docker has the necessary permissions:

   ```bash
   sudo usermod -aG docker $USER
   # Log out and back in for changes to take effect
   ```

3. **Certificate issues**: If you get SSL certificate warnings:

   ```bash
   make clean-certs
   make create-certs
   make install-certs
   ```

4. **Database connection issues**: Ensure the database service is running and healthy:
   ```bash
   docker-compose ps postgres
   docker-compose logs postgres
   ```

### Viewing Logs

```bash
# View all service logs
make logs

# View specific service logs
docker-compose logs -f backend
docker-compose logs -f frontend
docker-compose logs -f postgres
```

## Cleanup

To completely remove the project:

```bash
# Stop services and remove everything (containers, volumes, networks, certs, hosts)
make clean-all

# Or manually:
docker-compose down -v
docker network rm shared-network
rm -rf infra/docker/traefik/certs/*.crt infra/docker/traefik/certs/*.key
sudo sed -i '/pimono.local/d' /etc/hosts
```

## Additional Resources

### Frontend Development

- [Vue.js Documentation](https://vuejs.org/)
- [Vite Documentation](https://vitejs.dev/)
- [TypeScript Documentation](https://www.typescriptlang.org/)

### Backend Development

- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Horizon](https://laravel.com/docs/horizon)
- [PHP Documentation](https://www.php.net/docs.php)

### Infrastructure

- [Docker Documentation](https://docs.docker.com/)
- [Docker Compose Documentation](https://docs.docker.com/compose/)
- [Traefik Documentation](https://doc.traefik.io/traefik/)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)
