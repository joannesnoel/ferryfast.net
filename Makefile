.PHONY: help build up down restart logs shell migrate seed fresh test lint

# Default target
help:
	@echo "Ferry Ticketing System - Development Commands"
	@echo ""
	@echo "Usage: make [target]"
	@echo ""
	@echo "Backend (API):"
	@echo "  build       Build Docker images"
	@echo "  up          Start backend containers"
	@echo "  down        Stop all containers"
	@echo "  restart     Restart all containers"
	@echo "  logs        View container logs"
	@echo "  shell       Open shell in API container"
	@echo "  install     Install Laravel dependencies"
	@echo "  migrate     Run database migrations"
	@echo "  seed        Run database seeders"
	@echo "  fresh       Fresh migration with seeders"
	@echo "  test        Run tests"
	@echo "  lint        Run code linting"
	@echo "  queue       Start queue worker"
	@echo "  tinker      Open Laravel Tinker"
	@echo ""
	@echo "Frontend:"
	@echo "  frontend-up      Start frontend dev server"
	@echo "  frontend-down    Stop frontend container"
	@echo "  frontend-logs    View frontend logs"
	@echo "  frontend-shell   Open shell in frontend container"
	@echo "  frontend-install Install npm dependencies"
	@echo "  frontend-build   Build for production"
	@echo ""
	@echo "Full Stack:"
	@echo "  dev         Start both backend and frontend"
	@echo "  setup       First-time setup (backend only)"
	@echo "  setup-all   First-time setup (backend + frontend)"

# Docker commands
build:
	docker compose build

up:
	docker compose up -d

down:
	docker compose --profile frontend down

restart:
	docker compose restart

logs:
	docker compose logs -f

logs-api:
	docker compose logs -f api

logs-queue:
	docker compose logs -f queue

# Shell access
shell:
	docker compose exec api sh

shell-postgres:
	docker compose exec postgres psql -U ferry -d ferry_ticketing

shell-redis:
	docker compose exec redis redis-cli

# Laravel commands
install:
	docker compose exec api composer install

migrate:
	docker compose exec api php artisan migrate

seed:
	docker compose exec api php artisan db:seed

fresh:
	docker compose exec api php artisan migrate:fresh --seed

test:
	docker compose exec api php artisan test

lint:
	docker compose exec api ./vendor/bin/pint

queue:
	docker compose exec api php artisan queue:work

tinker:
	docker compose exec api php artisan tinker

# Key generation
key:
	docker compose exec api php artisan key:generate

# Cache commands
cache-clear:
	docker compose exec api php artisan cache:clear
	docker compose exec api php artisan config:clear
	docker compose exec api php artisan route:clear
	docker compose exec api php artisan view:clear

cache:
	docker compose exec api php artisan config:cache
	docker compose exec api php artisan route:cache
	docker compose exec api php artisan view:cache

# Frontend commands
frontend-up:
	docker compose --profile frontend up -d frontend

frontend-down:
	docker compose --profile frontend stop frontend

frontend-logs:
	docker compose --profile frontend logs -f frontend

frontend-shell:
	docker compose --profile frontend exec frontend sh

frontend-install:
	docker compose --profile frontend exec frontend npm install

frontend-build:
	docker compose --profile frontend exec frontend npm run build:pwa

# Development mode (run frontend locally for better DX)
frontend-dev:
	cd frontend && npm install && npm run dev

# Full stack
dev: up frontend-up
	@echo ""
	@echo "Development servers started!"
	@echo "  API:      http://localhost:8080"
	@echo "  Frontend: http://localhost:3000"
	@echo "  Mailpit:  http://localhost:8025"
	@echo "  MinIO:    http://localhost:9001"

# Full setup (first time) - backend only
setup: build up install key migrate seed
	@echo ""
	@echo "Backend setup complete!"
	@echo ""
	@echo "API available at http://localhost:8080"
	@echo "Mailpit UI available at http://localhost:8025"
	@echo "MinIO Console available at http://localhost:9001"
	@echo ""
	@echo "Default super admin credentials:"
	@echo "  Email: admin@ferrytickets.com"
	@echo "  Password: password"
	@echo ""
	@echo "To start the frontend, run: make frontend-dev"

# Full setup with frontend
setup-all: setup
	cd frontend && npm install
	@echo ""
	@echo "Frontend dependencies installed!"
	@echo "Run 'make frontend-dev' to start the frontend dev server"
