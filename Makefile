# Portal Alumni HIMAFORKA. Run `make help` for the list of commands.
# Every target runs through Docker, so it works the same on Windows, macOS and Linux.

COMPOSE  ?= docker compose
APP      = $(COMPOSE) exec app
RUN      = $(COMPOSE) run --rm --no-deps app
NODE     = $(COMPOSE) run --rm --no-deps node

.DEFAULT_GOAL := help
.PHONY: help setup build up down restart logs ps shell tinker install migrate fresh seed admin \
        test pint assets dev queue schedule mail db-shell db-export package clean

ifeq ($(OS),Windows_NT)
help: ## Show this help
	@powershell -NoProfile -Command "Select-String -Path Makefile -Pattern '^([a-zA-Z_-]+):.*?## (.*)$$' | ForEach-Object { '  {0,-12} {1}' -f $$_.Matches[0].Groups[1].Value, $$_.Matches[0].Groups[2].Value }"
else
help:
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'
endif

# ---------------------------------------------------------------- lifecycle

setup: build up install assets fresh ## First run: build images, install deps, build assets, migrate + seed demo data
	@echo "Portal:  http://localhost:8000   (demo logins in README)"
	@echo "Admin:   http://localhost:8000/admin"
	@echo "Mailpit: http://localhost:8025"

build: ## Build the Docker images
	$(COMPOSE) build

up: ## Start the stack in the background
	$(COMPOSE) up -d app scheduler db mailpit

down: ## Stop the stack
	$(COMPOSE) down

restart: down up ## Restart the stack

logs: ## Follow logs of all services
	$(COMPOSE) logs -f

ps: ## Show running services
	$(COMPOSE) ps

shell: ## Open a shell in the app container
	$(APP) bash

tinker: ## Open Laravel Tinker
	$(APP) php artisan tinker

# ---------------------------------------------------------------- app

install: ## Install Composer dependencies
	$(APP) composer install

migrate: ## Run database migrations
	$(APP) php artisan migrate

fresh: ## Drop all tables, migrate and seed demo data
	$(APP) php artisan migrate:fresh --seed

seed: ## Seed demo data
	$(APP) php artisan db:seed

admin: ## Create/update the admin from PORTAL_ADMIN_* in .env
	$(APP) php artisan db:seed --class=AdminSeeder --force

test: ## Run the test suite (SQLite in memory)
	$(APP) php artisan test

pint: ## Format PHP code with Laravel Pint
	$(APP) ./vendor/bin/pint

assets: ## Build front-end assets into public/build
	$(NODE) sh -c "npm ci --no-audit --no-fund && npm run build"

dev: ## Start the Vite dev server with hot reload (Ctrl+C to stop)
	$(COMPOSE) --profile dev up node

queue: ## Process queued jobs once (emails), like the cron job does
	$(APP) php artisan queue:work --stop-when-empty

schedule: ## Run the scheduler once, like the cPanel cron job
	$(APP) php artisan schedule:run

mail: ## Print the Mailpit URL
	@echo "http://localhost:8025"

# ---------------------------------------------------------------- database

db-shell: ## Open a MySQL shell
	$(COMPOSE) exec db mysql -uportal -psecret alumni_portal

db-export: ## Dump the local database to dist/database.sql (for phpMyAdmin import)
	$(APP) sh -c "mkdir -p dist && mysqldump -h db -uportal -psecret --no-tablespaces --skip-comments alumni_portal > dist/database.sql"
	@echo "Wrote dist/database.sql"

# ---------------------------------------------------------------- deploy

package: assets ## Build dist/alumni-portal.zip for upload to cPanel (no dev deps)
	$(RUN) sh docker/package.sh

clean: ## Remove build output (dist/, public/build)
	$(RUN) rm -rf dist public/build
