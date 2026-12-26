<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class ArticleRepository
{
    /**
     * Whitelisted ORDER BY columns. User input never reaches SQL directly.
     *
     * @var array<string, string>
     */
    private const SORT_COLUMNS = [
        'published_at' => 'a.published_at',
        'views'        => 'a.views',
    ];

    public function __construct(private readonly Database $database)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = <<<'SQL'
            SELECT
                a.id,
                a.slug,
                a.title,
                a.image_path,
                a.description,
                a.content,
                a.views,
                a.published_at
            FROM articles a
            WHERE a.slug = ?
            LIMIT 1
        SQL;

        return $this->database->queryOne($sql, [$slug]);
    }

    public function incrementViews(string $articleId): void
    {
        // Atomic update — never read-modify-write.
        $this->database->execute(
            'UPDATE articles SET views = views + 1 WHERE id = ?',
            [$articleId],
        );
    }

    public function countByCategory(string $categorySlug): int
    {
        $sql = <<<'SQL'
            SELECT COUNT(*) AS total
            FROM articles a
            INNER JOIN article_category ac ON ac.article_id = a.id
            INNER JOIN categories c ON c.id = ac.category_id
            WHERE c.slug = ?
        SQL;

        $row = $this->database->queryOne($sql, [$categorySlug]);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paginateByCategory(string $categorySlug, string $sort, int $page, int $perPage): array
    {
        $column = self::SORT_COLUMNS[$sort] ?? self::SORT_COLUMNS['published_at'];
        $offset = max(0, ($page - 1) * $perPage);

        $sql = sprintf(
            <<<'SQL'
                SELECT
                    a.id,
                    a.slug,
                    a.title,
                    a.image_path,
                    a.description,
                    a.views,
                    a.published_at
                FROM articles a
                INNER JOIN article_category ac ON ac.article_id = a.id
                INNER JOIN categories c ON c.id = ac.category_id
                WHERE c.slug = ?
                ORDER BY %s DESC, a.id DESC
                LIMIT %d OFFSET %d
            SQL,
            $column,
            $perPage,
            $offset,
        );

        return $this->database->query($sql, [$categorySlug]);
    }

    /**
     * Articles sharing at least one category with the given article.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSimilar(string $articleId, int $limit): array
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT DISTINCT
                    a.id,
                    a.slug,
                    a.title,
                    a.image_path,
                    a.description,
                    a.views,
                    a.published_at
                FROM articles a
                INNER JOIN article_category ac ON ac.article_id = a.id
                WHERE ac.category_id IN (
                    SELECT ac2.category_id
                    FROM article_category ac2
                    WHERE ac2.article_id = ?
                )
                AND a.id <> ?
                ORDER BY a.published_at DESC
                LIMIT %d
            SQL,
            $limit,
        );

        return $this->database->query($sql, [$articleId, $articleId]);
    }

    /**
     * @param string[] $excludeIds
     * @return array<int, array<string, mixed>>
     */
    public function getLatestExcluding(array $excludeIds, int $limit): array
    {
        $sql = 'SELECT a.id, a.slug, a.title, a.image_path, a.description, a.views, a.published_at FROM articles a';
        $params = [];

        if ($excludeIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($excludeIds), '?'));
            $sql .= sprintf(' WHERE a.id NOT IN (%s)', $placeholders);
            $params = array_values($excludeIds);
        }

        $sql .= sprintf(' ORDER BY a.published_at DESC LIMIT %d', $limit);

        return $this->database->query($sql, $params);
    }
}
