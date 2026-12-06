export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

.PHONY: env start

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

sh:
	docker compose exec php sh

composer:
	docker compose run --rm php composer $(filter-out $@,$(MAKECMDGOALS))

console:
	docker compose exec php bin/console $(filter-out $@,$(MAKECMDGOALS))

logs:
	docker compose logs -f

install:
	docker compose run --rm php composer install

start : build install up

env:
	@test -f .env || cp .env.example .env

%:
	@:
