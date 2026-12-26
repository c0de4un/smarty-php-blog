<?php

declare(strict_types=1);

use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

/**
 * Minimal UUID v7 (time-ordered) generator — no external dependency.
 */
function uuidV7(): string
{
    $milliseconds = (int) (microtime(true) * 1000);
    $bytes = random_bytes(16);

    $bytes[0] = chr(($milliseconds >> 40) & 0xFF);
    $bytes[1] = chr(($milliseconds >> 32) & 0xFF);
    $bytes[2] = chr(($milliseconds >> 24) & 0xFF);
    $bytes[3] = chr(($milliseconds >> 16) & 0xFF);
    $bytes[4] = chr(($milliseconds >> 8) & 0xFF);
    $bytes[5] = chr($milliseconds & 0xFF);
    $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x70); // version 7
    $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80); // variant RFC 4122

    $hex = bin2hex($bytes);

    return sprintf(
        '%s-%s-%s-%s-%s',
        substr($hex, 0, 8),
        substr($hex, 8, 4),
        substr($hex, 12, 4),
        substr($hex, 16, 4),
        substr($hex, 20, 12),
    );
}

function lorem(int $paragraphs): string
{
    $sentences = [
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit.',
        'Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
        'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.',
        'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum.',
        'Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia.',
    ];

    $result = [];

    for ($i = 0; $i < $paragraphs; $i++) {
        shuffle($sentences);
        $result[] = implode(' ', array_slice($sentences, 0, 3));
    }

    return implode("\n\n", $result);
}

$categories = [
    ['slug' => 'technology',  'name' => 'Technology',  'description' => 'Latest in technology.'],
    ['slug' => 'programming', 'name' => 'Programming', 'description' => 'Tips and tricks for developers.'],
    ['slug' => 'databases',   'name' => 'Databases',   'description' => 'SQL, indexing and storage.'],
    ['slug' => 'devops',      'name' => 'DevOps',      'description' => 'Docker, CI/CD and operations.'],
    ['slug' => 'life',        'name' => 'Life',        'description' => 'Notes about work-life balance.'],
];

$images = [
    '/images/article-bag.jpg',
    '/images/article-portrait.jpg',
    '/images/article-coffee.jpg',
];

$excerpt = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed diam nonummy nibh euismod tincidunt ut laoreet dolore magna aliquam erat volutpat.';

$articles = [
    ['title' => 'How Docker Changed Local Development', 'slug' => 'how-docker-changed-local-development', 'categories' => ['technology', 'devops'], 'daysAgo' => 1],
    ['title' => 'Understanding PHP 8.1 Fibers', 'slug' => 'understanding-php-81-fibers', 'categories' => ['technology', 'programming'], 'daysAgo' => 2],
    ['title' => 'A Pragmatic Guide to Redis Caching', 'slug' => 'a-pragmatic-guide-to-redis-caching', 'categories' => ['technology', 'databases'], 'daysAgo' => 3],
    ['title' => 'Writing Clean Code Without a Framework', 'slug' => 'writing-clean-code-without-a-framework', 'categories' => ['programming'], 'daysAgo' => 4],
    ['title' => 'PSR-12 in Practice', 'slug' => 'psr-12-in-practice', 'categories' => ['programming'], 'daysAgo' => 5],
    ['title' => 'Composition Over Inheritance', 'slug' => 'composition-over-inheritance', 'categories' => ['programming'], 'daysAgo' => 7],
    ['title' => 'Why Prepared Statements Matter', 'slug' => 'why-prepared-statements-matter', 'categories' => ['programming', 'databases'], 'daysAgo' => 8],
    ['title' => 'Indexing Strategies for MySQL', 'slug' => 'indexing-strategies-for-mysql', 'categories' => ['databases'], 'daysAgo' => 9],
    ['title' => 'Avoiding N+1 Queries with Window Functions', 'slug' => 'avoiding-n-plus-one-with-window-functions', 'categories' => ['databases', 'programming'], 'daysAgo' => 10],
    ['title' => 'UUID v7 as Primary Keys', 'slug' => 'uuid-v7-as-primary-keys', 'categories' => ['databases'], 'daysAgo' => 12],
    ['title' => 'Transactions and Isolation Levels', 'slug' => 'transactions-and-isolation-levels', 'categories' => ['databases'], 'daysAgo' => 13],
    ['title' => 'A Minimal CI Pipeline with Docker', 'slug' => 'a-minimal-ci-pipeline-with-docker', 'categories' => ['devops'], 'daysAgo' => 14],
    ['title' => 'Structured Logging to stderr', 'slug' => 'structured-logging-to-stderr', 'categories' => ['devops'], 'daysAgo' => 16],
    ['title' => 'Zero-Downtime Deploys for Small Apps', 'slug' => 'zero-downtime-deploys-for-small-apps', 'categories' => ['devops'], 'daysAgo' => 18],
    ['title' => 'Smarty Templates in 2026', 'slug' => 'smarty-templates-in-2026', 'categories' => ['technology', 'programming'], 'daysAgo' => 20],
    ['title' => 'Choosing the Right Sort Column', 'slug' => 'choosing-the-right-sort-column', 'categories' => ['programming', 'databases'], 'daysAgo' => 22],
    ['title' => 'Backups You Can Actually Restore', 'slug' => 'backups-you-can-actually-restore', 'categories' => ['databases', 'devops'], 'daysAgo' => 25],
    ['title' => 'Reading the Docker Compose File', 'slug' => 'reading-the-docker-compose-file', 'categories' => ['technology', 'devops'], 'daysAgo' => 28],
];

$config = new Config();
$database = new Database($config);
$cache = new Cache($config);

try {
    // FK-safe full reset so the seeder can run repeatedly.
    $database->execute('DELETE FROM article_category');
    $database->execute('DELETE FROM articles');
    $database->execute('DELETE FROM categories');

    $categoryIds = [];

    foreach ($categories as $category) {
        $id = uuidV7();
        $categoryIds[$category['slug']] = $id;

        $database->execute(
            'INSERT INTO categories (id, slug, name, description) VALUES (?, ?, ?, ?)',
            [$id, $category['slug'], $category['name'], $category['description']],
        );
    }

    $articleCount = 0;

    foreach ($articles as $index => $article) {
        $id = uuidV7();
        $publishedAt = date('Y-m-d H:i:s', strtotime(sprintf('-%d days', $article['daysAgo'])));
        $imagePath = $images[$index % count($images)];

        $database->execute(
            'INSERT INTO articles (id, slug, title, image_path, description, content, views, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id,
                $article['slug'],
                $article['title'],
                $imagePath,
                $excerpt,
                lorem(random_int(2, 4)),
                random_int(0, 500),
                $publishedAt,
            ],
        );

        foreach ($article['categories'] as $categorySlug) {
            $database->execute(
                'INSERT INTO article_category (article_id, category_id) VALUES (?, ?)',
                [$id, $categoryIds[$categorySlug]],
            );
        }

        $articleCount++;
    }

    $cache->invalidate('home_*');

    fwrite(STDOUT, sprintf(
        'Seeding completed: %d categories, %d articles%s',
        count($categories),
        $articleCount,
        PHP_EOL,
    ));
} catch (\Throwable $e) {
    fwrite(STDERR, sprintf('Seeding failed: %s%s', $e->getMessage(), PHP_EOL));
    exit(1);
}
