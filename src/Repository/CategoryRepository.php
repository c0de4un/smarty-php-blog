<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class CategoryRepository
{
    public function __construct(private readonly Database $database)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllWithArticles(): array
    {
        $sql = <<<'SQL'
            SELECT
                c.id,
                c.slug,
                c.name,
                c.description
            FROM categories c
            WHERE EXISTS (
                SELECT 1
                FROM article_category ac
                WHERE ac.category_id = c.id
            )
            ORDER BY c.name ASC
        SQL;

        return $this->database->query($sql);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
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

        return $this->database->queryOne($sql, [$slug]);
    }

    /**
     * Latest N articles per category in a single query (avoids N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLatestArticlesPerCategory(int $limit = 3): array
    {
        $sql = <<<'SQL'
            SELECT
                c.id           AS category_id,
                c.slug         AS category_slug,
                c.name         AS category_name,
                c.description  AS category_description,
                a.id           AS article_id,
                a.slug         AS article_slug,
                a.title        AS article_title,
                a.image_path   AS article_image_path,
                a.description  AS article_description,
                a.views        AS article_views,
                a.published_at AS article_published_at
            FROM categories c
            INNER JOIN (
                SELECT
                    ac.category_id,
                    ac.article_id,
                    ROW_NUMBER() OVER (
                        PARTITION BY ac.category_id
                        ORDER BY a.published_at DESC
                    ) AS rn
                FROM article_category ac
                INNER JOIN articles a ON a.id = ac.article_id
            ) ranked ON ranked.category_id = c.id AND ranked.rn <= ?
            INNER JOIN articles a ON a.id = ranked.article_id
            ORDER BY c.name ASC, a.published_at DESC
        SQL;

        $rows = $this->database->query($sql, [$limit]);

        return $this->groupByCategory($rows);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function groupByCategory(array $rows): array
    {
        $sections = [];

        foreach ($rows as $row) {
            $categoryId = (string) $row['category_id'];

            if (! isset($sections[$categoryId])) {
                $sections[$categoryId] = [
                    'id'          => $row['category_id'],
                    'slug'        => $row['category_slug'],
                    'name'        => $row['category_name'],
                    'description' => $row['category_description'],
                    'articles'    => [],
                ];
            }

            $sections[$categoryId]['articles'][] = [
                'id'           => $row['article_id'],
                'slug'         => $row['article_slug'],
                'title'        => $row['article_title'],
                'image_path'   => $row['article_image_path'],
                'description'  => $row['article_description'],
                'views'        => $row['article_views'],
                'published_at' => $row['article_published_at'],
            ];
        }

        return array_values($sections);
    }
}
