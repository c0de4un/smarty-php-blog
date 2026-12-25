# smarty-php-blog

PHP 8.1 blog written with Smarty, Redis, MySQL, Docker without frameworks.

## Requirements

- Docker
- Docker Compose

PHP, Composer, MySQL and Redis локально ставить не нужно: всё крутится в контейнерах.

## Start

1. Скопируй переменные окружения, если `.env` ещё нет:

```sh
copy .env.example .env
```

На Linux/macOS:

```sh
cp .env.example .env
```

2. Собери и запусти стек:

```sh
docker compose up -d --build
```

При старте `blog-php` сам выполнит `composer install`.

3. Открой сайт: [http://localhost:8080](http://localhost:8080)

Пока каркас приложения не собран, страница покажет версию PHP из контейнера.

## Services

| Service | Container   | Role                                      |
|---------|-------------|-------------------------------------------|
| `php`   | `blog-php`  | PHP 8.1-FPM, Composer, CLI                |
| `nginx` | `blog-nginx`| HTTP, порт `8080`                         |
| `mysql` | `blog-mysql`| MySQL 8, порт `3306`                      |
| `redis` | `blog-redis`| Redis 7, порт `6379`                      |

Код монтируется в контейнеры как volume, правки PHP/шаблонов видны сразу. Данные MySQL и Redis лежат в named volumes `mysql_data` и `redis_data`.

## PHP / Composer

Все PHP-команды выполняй внутри `blog-php`:

```sh
docker compose exec php php -v
docker compose exec php composer install
docker compose exec php composer require vendor/package
docker compose exec php php bin/migrate.php
```

Пока `bin/migrate.php` нет, последняя команда заработает на шаге схемы БД.

## Logs

```sh
docker compose logs -f
docker compose logs -f php
docker compose logs -f nginx
docker compose logs -f mysql
```

## Stop

Остановить контейнеры, данные MySQL и Redis сохранить:

```sh
docker compose down
```

Остановить и удалить volumes с данными:

```sh
docker compose down -v
```
