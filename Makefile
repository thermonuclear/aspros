.PHONY: up down restart logs shell shell-worker composer artisan migrate migrate-fresh seed clean test test-coverage pint pint-test pint-dirty install queue docs docs-validate npm-install

up:
	docker compose up -d --build
	docker compose exec php composer install --no-interaction
	docker compose exec php cp .env.example .env || true
	docker compose exec php php artisan key:generate --no-interaction
	docker compose exec php php artisan migrate --force
	docker compose exec php php artisan db:seed
	@echo "================================"
	@echo " Project is ready!"
	@echo " App:        http://localhost:8080"
	@echo " API Docs:   http://localhost:8080/docs"
	@echo " phpMyAdmin: http://localhost:8081"
	@echo "================================"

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

logs-queue:
	docker compose logs -f queue

shell:
	docker compose exec php bash

shell-mysql:
	docker compose exec mysql bash

shell-queue:
	docker compose exec queue bash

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

install: up

queue:
	docker compose exec php php artisan queue:work redis --queue=exports,default --tries=3 --sleep=3

queue-failed:
	docker compose exec php php artisan queue:failed

queue-retry:
	docker compose exec php php artisan queue:retry all

queue-flush:
	docker compose exec php php artisan queue:flush

npm-install:
	docker compose exec php npm install --prefix /var/www/html

docs:
	@echo "API Documentation: http://localhost:8080/docs"
	@echo "OpenAPI JSON:      http://localhost:8080/docs/openapi.json"

docs-validate:
	@echo "Validating OpenAPI spec..."
	docker compose exec php npx --prefix /var/www/html @apidevtools/swagger-cli validate /var/www/html/docs/openapi.json
