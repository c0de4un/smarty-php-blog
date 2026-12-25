# Coding Standards & Style Guide

> Правила кодирования для проекта `smarty-php-blog`.
> Синтезированы из стилей `laravel-sentiment-engine` и `php-refactor-exercise`
> с учётом специфики проекта (чистый PHP 8.1+, без фреймворков).

---

## 1. Файлы

### 1.1. Обязательная структура

Каждый PHP-файл начинается строго в таком порядке:

```php
<?php

declare(strict_types=1);

namespace App\Core;
```

| Элемент | Правило |
|---------|---------|
| `<?php` | Полный тег, без `?>` (PSR-12 §2.2) |
| Пустая строка | Обязательно после `<?php` |
| `declare(strict_types=1);` | **Обязательно** в каждом `.php` файле |
| Пустая строка | Обязательно после `declare` |
| `namespace` | Полное пространство имён |
| Пустая строка | После `use`-блоков |

### 1.2. Line endings

Только **LF** (`\n`). CRLF не допускается.

### 1.3. Кодировка

Только **UTF-8** без BOM.

---

## 2. Именование

| Элемент | Конвенция | Пример |
|---------|-----------|--------|
| Классы | `PascalCase` | `HomeController`, `CategoryRepository` |
| Интерфейсы | `IPascalCase` | `ICacheable`, `IRepository` |
| Методы (не-геттеры) | `camelCase` | `getLatestByCategory`, `dispatch` |
| Геттеры | `camelCase` с префиксом | `getName()`, `getSlug()`, `isPublished()` |
| Свойства | `camelCase` | `$templatePath`, `$cacheTtl` |
| Константы | `UPPER_SNAKE_CASE` | `DEFAULT_PAGE_SIZE`, `CACHE_TTL` |
| Переменные | `camelCase` | `$user`, `$items`, `$hasMore` |
| Файлы | `PascalCase.php` для классов | `Router.php`, `HomeController.php` |
| Неймспейсы | `PascalCase` | `App\Core`, `App\Repository` |

---

## 3. Классы

### 3.1. `final`

Все классы — `final`, если нет явной причины для наследования.

```php
final class Router
{
    // ...
}
```

### 3.2. `readonly`

Классы, не меняющие своё состояние после создания, — `readonly class`.

```php
final readonly class Config
{
    // ...
}
```

### 3.3. Видимость

Минимальная достаточная видимость:

| Элемент | Видимость по умолчанию |
|---------|----------------------|
| Свойства класса | `private` |
| Методы класса | `public` |
| Методы для переопределения | `protected` (редко, только если есть наследование) |
| Константы | `public` |

### 3.4. Constructor Property Promotion

Используется для простых DTO и классов с инъекцией зависимостей:

```php
final class View
{
    public function __construct(
        private readonly Config $config,
        private readonly string $templateDir,
    ) {
    }
}
```

Если логика инициализации сложная — выносить свойства отдельно:

```php
final class Database
{
    private \PDO $connection;

    public function __construct(Config $config): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config->get('DB_HOST'),
            $config->get('DB_PORT'),
            $config->get('DB_DATABASE'),
        );

        $this->connection = new \PDO(
            $dsn,
            $config->get('DB_USERNAME'),
            $config->get('DB_PASSWORD'),
            [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_EMULATE_PREPARES   => false,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ],
        );
    }
}
```

---

## 4. Типы

### 4.1. Strict types

`declare(strict_types=1);` — **обязательно** в каждом файле.

### 4.2. Return types

**Каждый метод** должен иметь объявленный тип возвращаемого значения.

```php
public function query(string $sql, array $params = []): array
public function handle(\Psr\Http\Message\ServerRequestInterface $request): Response
public static function getInstance(): ?self
```

`void` для методов без возврата значения:

```php
public function render(string $template, array $data = []): void
```

### 4.3. Parameter types

**Каждый параметр** метода должен иметь тип:

```php
public function __construct(
    private readonly Config $config,
    private readonly \Smarty\Smarty $smarty,
) {
}
```

### 4.4. Nullable types

Явный `?` для nullable:

```php
public function findOne(string $slug): ?array
```

### 4.5. Union / Intersection types

PHP 8.0+ — используем когда уместно:

```php
public function set(string $key, mixed $value): void
```

### 4.6. PHPDoc

PHPDoc используется **только** для:

- Generic-типов массивов (PHP не поддерживает нативные generic arrays):

```php
/**
 * @var array<string, mixed>
 */
private array $data;

/**
 * @param string[] $slugs
 * @return array<int, array<string, mixed>>
 */
public function findBySlugs(array $slugs): array
```

- `@var` для IDE type inference в блоках кода с динамическими типами:

```php
/** @var \PDO $connection */
$connection = $this->getConnection();
```

- `@throws` для исключений:

```php
/**
 * @throws \RuntimeException If Redis connection fails
 */
public function remember(string $key, int $ttl, callable $callback): ?array
```

- `@internal` / `@deprecated` / `@psalm-*` — по необходимости

**Не использовать** PHPDoc для того, что уже описано типами:

```php
// ❌ Не нужно:
/**
 * @param string $name
 * @return string
 */
public function getName(string $name): string

// ✅ Нужно:
public function getName(string $name): string
```

---

## 5. Форматирование (PSR-12)

### 5.1. Отступы

**4 пробела**. Табы не используются.

### 5.2. Скобки

Открывающая скобка — **на той же строке**:

```php
final class HomeController
{
    public function index(): void
    {
        // body
    }
}
```

### 5.3. Массивы

Короткий синтаксис `[]` (не `array()`):

```php
// ✅
$params = ['slug' => $slug, 'page' => $page];

// ❌
$params = array('slug' => $slug, 'page' => $page);
```

**Трейлинг-запятая** в многострочных массивах:

```php
$config = [
    'template_dir'  => $templateDir,
    'compile_dir'   => $compileDir,
    'cache_dir'     => $cacheDir,
];
```

В однострочных — без трейлинг-запятой:

```php
$routes = ['/home', '/about', '/contact'];
```

### 5.4. Строки

**Одинарные кавычки** по умолчанию. Двойные — только для интерполяции:

```php
// ✅
$message = 'Page not found';
$greeting = 'Hello, ' . $name;

// ✅ (интерполяция)
$sql = "SELECT * FROM articles WHERE slug = '$slug'";

// ❌
$message = "Page not found";
```

### 5.5. `sprintf` для сложных строк

```php
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $host,
    $port,
    $database,
);
```

### 5.6. Управление потоком

Операторы `if`/`else`/`foreach`/`while` — с пробелами перед `(`:

```php
if ($user === null) {
    return;
}

foreach ($items as $item) {
    // ...
}
```

Тернарный оператор — с пробелами:

```php
$value = $condition ? 'yes' : 'no';
```

### 5.7. Пустые строки

- Одна пустая строка между методами класса
- Одна пустая строка между логическими блоками внутри метода
- Одна пустая строка после `use`-блоков

---

## 6. Паттерны и архитектурные решения

### 6.1. Early return (Guard Clauses)

Предпочитать ранний возврат вложенным `if-else`:

```php
// ✅
public function findOne(string $slug): ?array
{
    if ($slug === '') {
        return null;
    }

    $result = $this->query(
        'SELECT * FROM articles WHERE slug = ?',
        [$slug],
    );

    return $result[0] ?? null;
}

// ❌
public function findOne(string $slug): ?array
{
    if ($slug !== '') {
        $result = $this->query(
            'SELECT * FROM articles WHERE slug = ?',
            [$slug],
        );
        return $result[0] ?? null;
    }
    return null;
}
```

### 6.2. Null coalescing и nullsafe

```php
// ✅
$name = $user?->name ?? 'Anonymous';
$page = $_GET['page'] ?? 1;

// ❌
$name = isset($user->name) ? $user->name : 'Anonymous';
```

### 6.3. Boundary enforcement

`min()`/`max()` для ограничения значений:

```php
$page = max(1, (int) ($_GET['page'] ?? 1));
$quality = max(0, min(100, $quality));
```

### 6.4. Assertions для инвариантов

Валидация входных данных конструктора:

```php
public function __construct(string $name, int $views, int $publishedAt)
{
    assert(! empty($name));
    assert($views >= 0);
    assert($publishedAt > 0);

    $this->name = $name;
    $this->views = $views;
    $this->publishedAt = $publishedAt;
}
```

### 6.5. Factory Pattern

Статические фабричные методы с `private` конструктором:

```php
final class Article
{
    private function __construct(
        private readonly string $id,
        private readonly string $title,
        private readonly string $slug,
        private readonly int $views,
        private readonly \DateTimeImmutable $publishedAt,
    ) {
    }

    public static function create(
        string $id,
        string $title,
        string $slug,
        int $views,
        \DateTimeImmutable $publishedAt,
    ): self {
        return new self($id, $title, $slug, $views, $publishedAt);
    }
}
```

### 6.6. Dependency Injection

Только конструкторная инъекция. Никаких статических зависимостей внутри классов:

```php
final class HomeController
{
    public function __construct(
        private readonly ArticleRepository $articleRepo,
        private readonly CategoryRepository $categoryRepo,
        private readonly View $view,
    ) {
    }

    public function index(): void
    {
        // ...
    }
}
```

### 6.7. Composition Root

В `public/index.php` — ручная сборка зависимостей, **без DI-контейнера**:

```php
$config = new Config();
$database = new Database($config);
$cache = new Cache($config);
$router = new Router();
$view = new View($config);

$homeController = new HomeController(
    new ArticleRepository($database),
    new CategoryRepository($database),
    $view,
);

$router->addRoute('GET', '/', [$homeController, 'index']);
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
```

---

## 7. Работа с БД (PDO)

### 7.1. Prepared statements

**Всегда** использовать prepared statements. Никакого интерполирования переменных в SQL:

```php
// ✅
$this->query(
    'SELECT * FROM articles WHERE slug = ?',
    [$slug],
);

// ❌
$this->query("SELECT * FROM articles WHERE slug = '$slug'");
```

### 7.2. PDO настройки

```php
new \PDO(
    $dsn,
    $username,
    $password,
    [
        \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_EMULATE_PREPARES   => false,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
    ],
);
```

### 7.3. Атомарные операции

Для счётчиков — атомарный `UPDATE`, не read-modify-write:

```php
// ✅ Атомарно
$this->execute(
    'UPDATE articles SET views = views + 1 WHERE id = ?',
    [$articleId],
);

// ❌ Read-modify-write (гонка при параллельных запросах)
$row = $this->queryOne('SELECT views FROM articles WHERE id = ?', [$articleId]);
$this->execute('UPDATE articles SET views = ? WHERE id = ?', [$row['views'] + 1, $articleId]);
```

### 7.4. SQL-запросы

- Псевдонимы таблиц: `a`, `c`, `ac` (article, category, article_category)
- Писать читаемо — каждый клаузу с новой строки для сложных запросов:

```php
$sql = <<<'SQL'
    SELECT
        c.id,
        c.slug,
        c.name,
        c.description
    FROM categories c
    WHERE c.slug = ?
    LIMIT 1
SQL;
```

---

## 8. Обработка ошибок

### 8.1. HTTP-ошибки

404 для не найденных ресурсов:

```php
if ($article === null) {
    http_response_code(404);
    $this->view->render('error/404');
    return;
}
```

### 8.2. Graceful degradation

Внешние сервисы (Redis, кэш) — не должны ронять приложение:

```php
try {
    $cached = $this->client->get($key);
    if ($cached !== null) {
        return json_decode($cached, true);
    }
} catch (\Throwable $e) {
    error_log(sprintf('Cache read failed: %s', $e->getMessage()));
}
```

### 8.3. Логирование

`error_log()` (в Docker — выводит в `stderr`):

```php
error_log(sprintf('Database connection failed: %s', $e->getMessage()));
```

---

## 9. Языковые конвенции

### 9.1. Код и комментарии

**Код — на английском.** Все неймспейсы, имена классов, методов, переменных — на английском.

### 9.2. Пользовательский интерфейс

Сообщения для пользователя — на языке интерфейса (по макету). Если макет на EN — текст на EN.

### 9.3. Комментарии в коде

Комментарии — на **английском**, только для объяснения **почему**, а не **что**:

```php
// Use window function to avoid N+1 queries per category.
// ROW_NUMBER() is indexed on published_at DESC.
$sql = <<<'SQL'
    SELECT * FROM (
        SELECT
            a.*,
            ROW_NUMBER() OVER (PARTITION BY ac.category_id ORDER BY a.published_at DESC) AS rn
        FROM articles a
        JOIN article_category ac ON ac.article_id = a.id
    ) ranked
    WHERE ranked.rn <= 3
SQL;
```

---

## 10. Чек-лист перед коммитом

- [ ] `declare(strict_types=1);` в каждом файле
- [ ] Все методы имеют return type
- [ ] Все параметры имеют type hints
- [ ] Классы `final` (если нет наследования)
- [ ] Короткий синтаксис массивов `[]`
- [ ] Одинарные кавычки по умолчанию
- [ ] Early return вместо вложенных `if-else`
- [ ] Prepared statements для всех SQL-запросов
- [ ] Нет `var_dump()`, `print_r()`, `die()`, `exit` (кроме CLI)
- [ ] Нет паролей/секретов в коде
- [ ] `.env` не в коммите
- [ ] LF line endings
- [ ] Файл не содержит trailing whitespace
