# Ferry Ticketing System

A multi-tenant ferry ticketing platform built with Laravel 11 (API) and Quasar Framework (Vue 3 PWA).

## Tech Stack

- **Backend:** Laravel 11, PHP 8.3, PostgreSQL 15, Redis 7
- **Frontend:** Quasar 2 (Vue 3), Pinia, TypeScript
- **Infrastructure:** Docker, Nginx, MinIO (S3-compatible)

## Requirements

- Docker & Docker Compose
- Make (optional, for convenience commands)

## Quick Start

```bash
# Clone the repository
git clone <repository-url>
cd ferry-ticketing

# Copy environment files
cp .env.example .env
cp backend/.env.example backend/.env

# Start everything (first time setup)
make setup

# Or manually:
docker-compose build
docker-compose up -d
docker-compose exec api composer install
docker-compose exec api php artisan key:generate
docker-compose exec api php artisan migrate --seed
```

## Services

| Service | URL | Description |
|---------|-----|-------------|
| API | http://localhost:8080 | Laravel API |
| Mailpit | http://localhost:8025 | Email testing UI |
| MinIO Console | http://localhost:9001 | S3 storage UI |
| PostgreSQL | localhost:5432 | Database |
| Redis | localhost:6379 | Cache & Queues |

## Default Credentials

### Super Admin (Platform Administrator)
- Email: `admin@ferrytickets.com`
- Password: `password`
- Access: Full platform management, tenant management, commissions

### Operator Owner (Ferry Company Owner)
- Email: `owner@oceanferries.com`
- Password: `password`
- Access: Full operator dashboard, vessels, routes, schedules, bookings, reports

### Operator Manager
- Email: `manager@oceanferries.com`
- Password: `password`
- Access: Operator dashboard, manage schedules, bookings, check-in

### Ticket Agent
- Email: `agent@oceanferries.com`
- Password: `password`
- Access: Check-in, booking lookup, passenger assistance

### Test Passenger
- Email: `passenger@example.com`
- Password: `password`
- Access: Passenger booking flow, my bookings

### MinIO (S3 Storage)
- Access Key: `minioadmin`
- Secret Key: `minioadmin`

## Development Commands

```bash
# Start/stop containers
make up
make down
make restart

# View logs
make logs
make logs-api

# Shell access
make shell          # API container
make shell-postgres # PostgreSQL
make shell-redis    # Redis

# Laravel commands
make migrate        # Run migrations
make seed           # Run seeders
make fresh          # Fresh migrate + seed
make test           # Run tests
make tinker         # Laravel Tinker

# Cache
make cache-clear    # Clear all caches
make cache          # Cache config, routes, views
```

## Project Structure

```
ferry-ticketing/
├── backend/                 # Laravel API
│   ├── app/
│   │   ├── Enums/          # PHP Enums
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   ├── Middleware/
│   │   │   └── Requests/
│   │   ├── Models/
│   │   ├── Services/
│   │   ├── Traits/
│   │   └── Providers/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   └── api.php
│   └── config/
│
├── frontend/               # Quasar PWA (to be created)
│
├── docker/
│   ├── php/
│   ├── nginx/
│   └── postgres/
│
├── docker-compose.yml
├── Makefile
└── DEVELOPMENT_ROADMAP.md
```

## API Endpoints

### Authentication
- `POST /api/v1/auth/register` - Register passenger
- `POST /api/v1/auth/login` - Login
- `POST /api/v1/auth/logout` - Logout
- `GET /api/v1/auth/me` - Get current user

### Passenger (requires X-Tenant-ID header)
- `GET /api/v1/passenger/ports` - List ports
- `GET /api/v1/passenger/schedules` - Search schedules
- `POST /api/v1/passenger/bookings` - Create booking

### Operator (requires auth + tenant)
- `GET /api/v1/operator/dashboard` - Dashboard stats
- CRUD for vessels, ports, routes, schedules
- `GET /api/v1/operator/check-in/lookup` - Lookup booking

### Admin (super admin only)
- CRUD for tenants
- Fee configuration
- Commission management

## Multi-Tenancy

Tenants are resolved via:
1. `X-Tenant-ID` header
2. `X-Tenant-Slug` header
3. Subdomain (e.g., `tenant-slug.ferrytickets.com`)
4. Custom domain

## License

Proprietary
