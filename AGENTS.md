# AGENTS.md

> Operating guide for AI agents (and humans) working in this repository.
> This is the single entry point for how to build, run, and change the code.
> Read it fully before making changes, and read `CODESTYLE.md` before writing any PHP.

---

## 1. Project Overview

`smarty-php-blog` is a small, fully working blog built on **plain PHP 8.1+ with Smarty and MySQL**, deliberately **without any framework**. It is a technical assessment task, so the evaluation criteria are:

- Simplicity, readability, and code structure.
- Project structure.
- Correct and safe MySQL usage.
- Degree of independent implementation.
- Depth of understanding of the solution.

**Hard constraints (do not violate):**

- No frameworks (Laravel, Symfony, Slim, etc.) — neither full nor micro.
- No ORM (Doctrine, Eloquent, Cycle). Raw SQL via PDO only.
- No DI container. Dependencies are wired manually in the composition root.
- Content is created via a CLI seeder only — there is no admin panel, no auth, no file uploads, no REST API.
- Do not add a dependency that solves a problem you can solve in a few lines of clear code.

**Source of truth:** the original task specification (SRS). When business rules conflict, the specification wins. When this file and `CODESTYLE.md` conflict on style, `CODESTYLE.md` wins.

---

## 2. Tech Stack

| Layer        | Technology             | Version      | Notes                                        |
|--------------|------------------------|--------------|----------------------------------------------|
| Language     | PHP                    | 8.1+ (FPM)   | `declare(strict_types=1);` everywhere        |
| Templating   | Smarty                 | ^5.4         | installed via Composer                       |
| Database     | MySQL                  | 8.0          | accessed via PDO, `utf8mb4`                  |
| Cache        | Redis                  | 7 (alpine)   | **phpredis** (PECL extension) — not Predis   |
| Web server   | Nginx                  | alpine       | front controller routing                     |
| Runtime      | Docker / Docker Compose| —            | only Docker is required on the host          |
| Styles       | SCSS                   | —            | compiled to `public/css/app.css`             |

Autoloading: PSR-4, namespace `App\` maps to `src/` (see `composer.json`).

---

## 3. Repository Layout

```
smarty-php-blog/
├── bin/                  # CLI entry points (migrate.php, seed.php) and helper scripts (*.sh)
├── database/             # schema.sql and seed data sources
├── docker/               # Dockerfile, php.ini, entrypoint.sh, nginx/default.conf
├── public/               # ONLY web root: index.php (front controller), css/, images/
├── scss/                 # SCSS sources (compiled to public/css/app.css)
├── src/
│   ├── Core/             # infrastructure: Config, Database, Cache, Router, View
│   ├── Controller/       # HTTP handlers: Home, Category, Article
│   └── Repository/       # data access: CategoryRepository, ArticleRepository
├── templates/            # Smarty templates: layout.tpl, home.tpl, category.tpl, article.tpl, error/
├── var/
│   ├── cache/            # Smarty cache (git-ignored)
│   └── templates_c/      # Smarty compiled templates (git-ignored)
├── compose.yml           # services: php, nginx, mysql, redis
├── CODESTYLE.md          # authoritative style guide
└── AGENTS.md             # this file
```

Rules:

- `public/` is the only directory exposed by Nginx. Never place application code outside `src/`, and never put configuration in the web root.
- `var/cache` and `var/templates_c` are generated and git-ignored. Never commit them.
- One class per file; the file name matches the class name (`PascalCase.php`).

---

## 4. Commands

Everything runs in Docker. PHP, Composer, MySQL, and Redis are **not** installed on the host.

### Stack lifecycle

```sh
docker compose up -d --build     # build and start all services
docker compose down              # stop, keep data volumes
docker compose down -v           # stop and wipe data volumes
docker compose logs -f php       # follow logs (also: nginx, mysql, redis)
```

The site is served at http://localhost:8080.

### PHP / Composer (run inside the `blog-php` container)

```sh
docker compose exec php php -v
docker compose exec php composer install
docker compose exec php composer require vendor/package
docker compose exec php composer dump-autoload -o
```

### Application CLI (PHP, run inside `blog-php`)

| Command                                             | Purpose                                  |
|-----------------------------------------------------|------------------------------------------|
| `docker compose exec php php bin/migrate.php`       | create the database and apply the schema |
| `docker compose exec php php bin/seed.php`          | seed categories, articles, and M:N links |

### Host helper scripts (`bin/*.sh`)

Portable wrappers so long commands are not retyped. `make` is intentionally **not** used — the project targets Windows + CMD, where `make` is unavailable without WSL/Git Bash.

| Script            | Wraps                                              |
|-------------------|----------------------------------------------------|
| `bin/up.sh`       | `docker compose up -d --build`                     |
| `bin/down.sh`     | `docker compose down`                              |
| `bin/migrate.sh`  | `docker compose exec php php bin/migrate.php`      |
| `bin/seed.sh`     | `docker compose exec php php bin/seed.php`         |
| `bin/sass.sh`     | compile SCSS to `public/css/app.css`               |

> Status: the PHP CLI entry points and the `*.sh` wrappers are part of the implementation plan and may not exist yet. If one is missing, fall back to the equivalent `docker compose exec` command. When you add a script, make it idempotent and document it here.

---

## 5. Environment & Services

Configuration comes from `.env` (copied from `.env.example`, git-ignored). **Never commit `.env`.**

| Service | Container    | Port      | Role                     |
|---------|--------------|-----------|--------------------------|
| `php`   | `blog-php`   | 9000      | PHP 8.1-FPM, Composer, CLI |
| `nginx` | `blog-nginx` | 8080 → 80 | HTTP, front controller   |
| `mysql` | `blog-mysql` | 3306      | MySQL 8.0                |
| `redis` | `blog-redis` | 6379      | Redis 7                  |

Environment variables (see `.env.example`): `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REDIS_HOST`, `REDIS_PORT`.

Code is bind-mounted into the containers, so edits to PHP and templates are visible immediately. MySQL and Redis data live in the named volumes `mysql_data` and `redis_data`.

---

## 6. Architecture

Single entry point → router → controller → repository → view.

```mermaid
flowchart LR
    Browser --> Nginx
    Nginx --> FrontController
    FrontController --> Router
    Router --> Controller
    Controller --> Repository
    Controller --> Cache
    Repository --> MySQL
    Cache --> Redis
    Controller --> View
    View --> Smarty
    Smarty --> Browser
```

Layers:

- **Core** (`src/Core`) — infrastructure primitives with no knowledge of the domain: `Config` (`.env` reader), `Database` (PDO wrapper), `Cache` (Redis wrapper), `Router` (GET routing), `View` (Smarty wrapper).
- **Controller** (`src/Controller`) — turns an HTTP request into a response; orchestrates repositories, cache, and view. No SQL here.
- **Repository** (`src/Repository`) — the only place that talks to the database. Returns arrays or DTOs, not view models.

Composition root: all dependencies are wired by hand in `public/index.php` — no DI container.

```php
$config = new Config();
$database = new Database($config);
$cache = new Cache($config);
$view = new View($config);
$router = new Router();

$homeController = new HomeController(
    new ArticleRepository($database),
    new CategoryRepository($database),
    $cache,
    $view,
);
$router->addRoute('GET', '/', [$homeController, 'index']);
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
```

Guidelines:

- Constructor injection only; no static or service-locator access inside classes.
- One route → one controller action. Keep controllers thin.
- Route params (`{slug}`, `{page}`) are validated at the controller boundary; unknown or invalid values produce a clean 404, never a SQL error.

---

## 7. Database Conventions

Full rules live in `CODESTYLE.md §7`. The essentials:

- **Always** use prepared statements; never interpolate values into SQL.
- Configure PDO once with:
  ```php
  \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
  \PDO::ATTR_EMULATE_PREPARES   => false,
  \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
  ```
  charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Schema is many-to-many: `categories`, `articles`, `article_category`. Use `CHAR(36)` UUID primary keys (UUID v7 preferred), foreign keys with `ON DELETE CASCADE`, and indexes on `published_at`, `views`, and `category_id`.
- View counters use an atomic update — `UPDATE articles SET views = views + 1 WHERE id = ?` — never read-modify-write.
- Sorting is whitelisted: map allowed `sort` values (`views`, `published_at`) to SQL; never pass user input into `ORDER BY`.
- Avoid N+1: fetch "latest N per category" in a single query using `ROW_NUMBER() OVER (PARTITION BY ...)`.

---

## 8. Caching Conventions

The Redis client is **Predis** (`predis/predis`, installed via Composer). The `phpredis` PECL extension stays enabled in `docker/php/Dockerfile`, but application code uses `Predis\Client`.

- Pattern: **Cache-Aside**. On read, check Redis; on a miss, load from MySQL, store the result, then return.
- **Graceful degradation is mandatory**: wrap every Redis call in `try/catch`. If Redis is unavailable, the request must fall back to MySQL and still succeed — the site must never return 500 because of the cache. Log failures via `error_log()`.
- Set a TTL on every cached entry.
- Invalidate explicitly when data changes (for example, the seeder deletes affected keys). There is no admin UI, so writes only happen through the CLI.
- Example:

  ```php
  $sections = $cache->remember('home_sections_v1', 3600, function () use ($articleRepo) {
      return $articleRepo->getLatestByCategory(3);
  });
  ```

---

## 9. Coding Standards

`CODESTYLE.md` is the authoritative style guide — read it before writing code. Key non-negotiables:

- `declare(strict_types=1);` in every PHP file; LF endings; UTF-8 without BOM; 4-space indentation.
- Every method declares a return type; every parameter is typed.
- Classes are `final` unless inheritance is explicitly needed.
- `camelCase` methods and properties, `PascalCase` classes, `UPPER_SNAKE_CASE` constants, `IPascalCase` interfaces.
- Short array syntax `[]`; single quotes unless interpolation is required; PSR-12 braces and spacing.
- Early return over nested `if/else`.
- No `var_dump()`, `print_r()`, `die()`, or `exit` outside CLI scripts; no secrets in code.

---

## 10. Testing & Definition of Done

There is no test framework in scope. Verify behavior manually against the acceptance criteria:

- [ ] Home shows only categories that have posts, exactly 3 latest posts each, with a "View All" link per category.
- [ ] Category page shows name, description, and the article list; both sort orders work; pagination works and the active sort is preserved across page links.
- [ ] Article page shows all fields, increments views, and shows 3 similar posts (excluding itself) with a fallback when fewer than 3 exist.
- [ ] An article in 2+ categories appears under both; a category with no posts is hidden on Home.
- [ ] `page=abc`, `page=999`, and `sort=drop table` → clean 404 or default, never a SQL error.
- [ ] `docker compose up -d --build` followed by migration and seed brings the site up from a clean clone.
- [ ] `docker stop blog-redis` → the site still responds (graceful degradation).
- [ ] No secrets, compiled templates, or `vendor/` are committed; `.env.example` is present.

---

## 11. Git Conventions

- Use **Conventional Commits**: `feat(scope): ...`, `fix(scope): ...`, `perf(scope): ...`, `style(scope): ...`, `docs(scope): ...`, `chore(scope): ...`, `build(scope): ...`.
- Commit in **logical, staged steps** as work progresses — the reviewer wants to see the development history, not a single final dump.
- Keep each commit building; it should not break the stack.
- Do not commit `.env`, `vendor/`, `var/cache/`, `var/templates_c/`, or compiled CSS in `public/css/`.

**AI usage disclosure is mandatory.** The task explicitly asks how AI was used. Maintain an honest note (for example in `README.md`) describing what AI helped with (decomposition, SQL consultation, lorem generation, review) and stating that architecture, implementation, and final decisions are the author's.

---

## 12. Security Rules

- Escape all template output in Smarty (`|escape`); never render raw user input.
- Use prepared statements everywhere; whitelist dynamic identifiers such as `ORDER BY` columns.
- Validate and clamp numeric inputs at the boundary (`max(1, (int) ($_GET['page'] ?? 1))`).
- Keep configuration and secrets outside `public/`.
- Return proper status codes (404/500) with dedicated templates.

---

## 13. Do / Don't for Agents

**Do**

- Read `CODESTYLE.md` and this file before changing code.
- Keep the code small, readable, and framework-free.
- Put SQL only in repositories; put infrastructure only in `Core`.
- Wrap every external call (Redis, and later any network I/O) with error handling.
- Prefer the simplest solution that satisfies the specification.

**Don't**

- Don't introduce frameworks, ORMs, or DI containers.
- Don't add a dependency for something a few lines of clear code can do.
- Don't duplicate `CODESTYLE.md` rules elsewhere — link to it instead.
- Don't commit generated artifacts or secrets.
- Don't put application logic in `public/` or in views.

---

## 14. References

- `CODESTYLE.md` — authoritative coding standards.
- `README.md` — quickstart and services overview.
- `step_1_plan.txt` — detailed plan for the first implementation step (bootstrap: Config, Database, Cache, Router, View, front controller).
- `compose.yml`, `docker/nginx/default.conf` — infrastructure reference.
