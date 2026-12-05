# mylib

Мой проект, для демонстрации примеров работ с современными текхнологиями.

## Стек

| Component   | Version        |
|-------------|----------------|
| PHP         | 8.4 (php-fpm)  |
| Symfony     | 7.4 LTS        |
| PostgreSQL  | 16             |
| Nginx       | 1.27           |
| Docker Compose | v2          |

## Для тех кто хочет развернуть у себя и убедиться что все работает  

Внимание . Настраивал все внутри контейнера. Не требуется ничего кроме 
- Docker with Compose v2
- Git

## Quick start

```bash
git clone https://github.com/xxNpCxx/mylib.git
cd mylib

# Linux only
export HOST_UID=$(id -u) HOST_GID=$(id -g)

docker compose build
docker compose run --rm php composer install
docker compose up -d
```
# Проверить что все работает.

```bash
docker compose ps
```

## Roadmap на будущее

- [x] Week 1: Docker, Symfony, Doctrine, create order API, tests, CI
- [ ] Week 2: JWT, catalog, order lifecycle
- [ ] Week 3: Redis (cache, rate limit, idempotency, locks)
- [ ] Week 4: RabbitMQ (payments, notifications, retries, DLQ, delayed cancel)
- [ ] Week 5: Kafka + Transactional Outbox
- [ ] Week 6: ClickHouse analytics
- [ ] Week 7: MongoDB
- [ ] Week 8: Structured logging with trace id, metrics
- [ ] Week 9: Polish: diagrams, ADRs, load testing

## Лицензия

MIT
