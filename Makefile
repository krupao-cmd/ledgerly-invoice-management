SHELL := /bin/sh
COMPOSE := docker compose
STAGING_ENV := .env.staging

.DEFAULT_GOAL := up

.PHONY: up setup down restart logs ps migrate seed build test ci stage stage-down help

up:
	$(COMPOSE) up -d --build --wait
	@printf '\nLedgerly Invoice Management is ready:\n  Frontend: http://localhost:3000/invoices\n  API:      http://localhost:8080/api/invoices\n\n'

setup: up

down:
	$(COMPOSE) down

restart: down up

logs:
	$(COMPOSE) logs -f --tail=100

ps:
	$(COMPOSE) ps

migrate:
	$(COMPOSE) exec -T backend php artisan migrate --force

seed:
	$(COMPOSE) exec -T backend php artisan db:seed --force

build:
	$(COMPOSE) build

test:
	$(COMPOSE) run --rm --no-deps \
		-e APP_ENV=testing \
		-e DB_CONNECTION=sqlite \
		-e DB_DATABASE=:memory: \
		--entrypoint php backend vendor/bin/phpunit

ci: build test

stage:
	@test -f $(STAGING_ENV) || { echo "Missing $(STAGING_ENV). Copy .env.staging.example and fill in secrets."; exit 1; }
	$(COMPOSE) --env-file $(STAGING_ENV) up -d --build --wait
	@echo "Staging deployment is healthy."

stage-down:
	@test -f $(STAGING_ENV) || { echo "Missing $(STAGING_ENV)."; exit 1; }
	$(COMPOSE) --env-file $(STAGING_ENV) down

help:
	@printf '%s\n' \
		'make / make up  Build and start everything, including migrations and seeds' \
		'make down       Stop containers without deleting database data' \
		'make restart    Restart the full stack' \
		'make logs       Follow container logs' \
		'make ps         Show service health' \
		'make test       Run backend API tests' \
		'make ci         Build all images and run tests' \
		'make stage      Deploy using .env.staging'
