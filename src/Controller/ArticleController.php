<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Repository\ArticleRepository;

final class ArticleController
{
    private const SIMILAR_LIMIT = 3;

    public function __construct(
        private readonly ArticleRepository $articleRepository,
        private readonly View $view,
    ) {
    }

    public function show(string $slug): void
    {
        $article = $this->articleRepository->findBySlug($slug);

        if ($article === null) {
            $this->notFound();

            return;
        }

        $articleId = (string) $article['id'];

        $this->articleRepository->incrementViews($articleId);

        $similar = $this->articleRepository->getSimilar($articleId, self::SIMILAR_LIMIT);
        $similar = $this->fillSimilar($similar, $articleId);

        $article['views'] = (int) $article['views'] + 1;

        $this->view->render('article', [
            'pageTitle' => $article['title'],
            'article'   => $article,
            'similar'   => $similar,
        ]);
    }

    /**
     * Top up "similar" with the latest articles when fewer than the limit exist.
     *
     * @param array<int, array<string, mixed>> $similar
     * @return array<int, array<string, mixed>>
     */
    private function fillSimilar(array $similar, string $articleId): array
    {
        if (count($similar) >= self::SIMILAR_LIMIT) {
            return array_slice($similar, 0, self::SIMILAR_LIMIT);
        }

        $exclude = array_merge([$articleId], array_column($similar, 'id'));
        $needed = self::SIMILAR_LIMIT - count($similar);

        $fallback = $this->articleRepository->getLatestExcluding($exclude, $needed);

        return array_merge($similar, $fallback);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view->render('error/404', ['pageTitle' => '404 — Page Not Found']);
    }
}
