export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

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
	docker compose run --rm php composer $(ARGS)

console:
	docker compose exec php bin/console $(ARGS)

logs:
	docker compose logs -f

env:
	@test -f .env || cp .env.example .env

install: env
	docker compose run --rm php composer install

start: build install up

test:
	docker compose run --rm php bin/phpunit

stan:
	docker compose run --rm php vendor/bin/phpstan analyse --memory-limit=1G

cs:
	docker compose run --rm php tools/php-cs-fixer/vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix:
	docker compose run --rm php tools/php-cs-fixer/vendor/bin/php-cs-fixer fix

check: cs stan test
