# smarty-php-blog

PHP 8.1 blog written with Smarty, MySQL, Redis and Docker — without frameworks.

## Requirements

- Docker
- Docker Compose

PHP, Composer, MySQL и Redis локально ставить не нужно: всё крутится в контейнерах.

## Quickstart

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

3. Создай схему и наполни базу:

```sh
docker compose exec php php bin/migrate.php
docker compose exec php php bin/seed.php
```

4. Открой сайт: [http://localhost:8080](http://localhost:8080)

## Services

| Service | Container   | Role                                       |
|---------|-------------|--------------------------------------------|
| `php`   | `blog-php`  | PHP 8.1-FPM, Composer, CLI                 |
| `nginx` | `blog-nginx`| HTTP, порт `8080`                          |
| `mysql` | `blog-mysql`| MySQL 8, порт `3306`                       |
| `redis` | `blog-redis`| Redis 7, порт `6379`                       |

Код монтируется в контейнеры как volume, правки PHP/шаблонов видны сразу. Данные MySQL и Redis лежат в named volumes `mysql_data` и `redis_data`.

## Commands

Все PHP-команды выполняй внутри `blog-php`:

```sh
docker compose exec php php -v
docker compose exec php composer install
docker compose exec php composer update
docker compose exec php php bin/migrate.php   # схема БД
docker compose exec php php bin/seed.php      # демо-данные
```

Host-обёртки (Windows + CMD: `sh bin/up.sh` из Git Bash/WSL):

| Script             | Wraps                                          |
|--------------------|------------------------------------------------|
| `bin/up.sh`        | `docker compose up -d --build`                 |
| `bin/down.sh`      | `docker compose down`                          |
| `bin/migrate.sh`   | `docker compose exec php php bin/migrate.php`  |
| `bin/seed.sh`      | `docker compose exec php php bin/seed.php`     |
| `bin/sass.sh`      | компиляция `scss/app.scss` → `public/css/app.css` |

Сборка стилей (`bin/sass.sh`) выполняется в разовом контейнере `node:20-alpine`, поэтому Node на хосте не нужен.

## Routes

| Method | Path                | Description                          |
|--------|---------------------|--------------------------------------|
| GET    | `/`                 | Home: категории с 3 последними постами |
| GET    | `/category/{slug}`  | Список статей категории (`?sort=`, `?page=`) |
| GET    | `/article/{slug}`   | Статья + 3 похожих поста             |

## Architecture

Single entry point → router → controller → repository → view. Composition root — `public/index.php`, без DI-контейнера.

```
public/index.php → Router → Controller → Repository → MySQL
                                    ↘ Cache → Redis
                                    ↘ View → Smarty
```

## Stop

```sh
docker compose down       # остановить, данные сохранить
docker compose down -v     # остановить и удалить volumes
```

