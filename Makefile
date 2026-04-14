.PHONY: up down restart logs shell composer artisan migrate seed clean test

up:
	docker compose up -d --build
	docker compose exec php composer install --no-interaction
	docker compose exec php php artisan key:generate --no-interaction
	docker compose exec php php artisan migrate --force
	@echo "Ready: http://localhost:8080"
	@echo "phpMyAdmin: http://localhost:8081"

down:
	docker compose down

restart:
	docker compose restart

logs:
	docker compose logs -f

logs-php:
	docker compose logs -f php

logs-nginx:
	docker compose logs -f nginx

logs-mysql:
	docker compose logs -f mysql

shell:
	docker compose exec php bash

shell-mysql:
	docker compose exec mysql bash

composer:
	docker compose exec php composer $(ARGS)

artisan:
	docker compose exec php php artisan $(ARGS)

migrate:
	docker compose exec php php artisan migrate --force

migrate-fresh:
	docker compose exec php php artisan migrate:fresh --force

seed:
	docker compose exec php php artisan db:seed

test:
	docker compose exec php php artisan test

test-coverage:
	docker compose exec php php artisan test --coverage

pint:
	docker compose exec php ./vendor/bin/pint --verbose

pint-test:
	docker compose exec php ./vendor/bin/pint --test --verbose

pint-dirty:
	docker compose exec php ./vendor/bin/pint --dirty --verbose

clean:
	docker compose down -v
	docker compose rm -f

install:
	docker compose up -d --build
	docker compose exec php composer install --no-interaction
	docker compose exec php php artisan key:generate --no-interaction
	docker compose exec php php artisan migrate --force
	@echo "Installation complete: http://localhost:8080"
