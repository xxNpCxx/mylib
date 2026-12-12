export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

PHP = docker compose run --rm -T php

.PHONY: up down build sh composer console logs env install start test stan cs cs-fix check

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

sh:
	docker compose exec php sh

composer:
	$(PHP) composer $(ARGS)

console:
	$(PHP) bin/console $(ARGS)

logs:
	docker compose logs -f

env:
	@test -f .env || cp .env.example .env

install: env
	$(PHP) composer install --no-interaction --prefer-dist
	$(PHP) composer install --no-interaction --prefer-dist --working-dir=tools/php-cs-fixer

start: build install up

test:
	$(PHP) vendor/bin/phpunit
test: db-test
	$(PHP) vendor/bin/phpunit
stan:
	$(PHP) bin/console cache:warmup
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G

cs:
	$(PHP) tools/php-cs-fixer/vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix:
	$(PHP) tools/php-cs-fixer/vendor/bin/php-cs-fixer fix

migrate:
	$(PHP) bin/console doctrine:migrations:migrate --no-interaction

db-test:
	$(PHP) bin/console doctrine:database:create --env=test --if-not-exists
	$(PHP) bin/console doctrine:migrations:migrate --env=test --no-interaction

check: cs stan test
