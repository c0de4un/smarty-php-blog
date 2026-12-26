<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;

final class CategoryController
{
    private const DEFAULT_SORT = 'published_at';
    private const PER_PAGE = 6;

    /** @var string[] */
    private const ALLOWED_SORTS = ['published_at', 'views'];

    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly ArticleRepository $articleRepository,
        private readonly View $view,
    ) {
    }

    public function show(string $slug): void
    {
        $category = $this->categoryRepository->findBySlug($slug);

        if ($category === null) {
            $this->notFound();

            return;
        }

        $sort = $this->resolveSort($_GET['sort'] ?? null);
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $total = $this->articleRepository->countByCategory($slug);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));

        if ($page > $pages) {
            $this->notFound();

            return;
        }

        $articles = $this->articleRepository->paginateByCategory($slug, $sort, $page, self::PER_PAGE);

        $this->view->render('category', [
            'pageTitle' => $category['name'],
            'category'  => $category,
            'articles'  => $articles,
            'sort'      => $sort,
            'page'      => $page,
            'pages'     => $pages,
            'total'     => $total,
        ]);
    }

    private function resolveSort(?string $sort): string
    {
        if ($sort === null || ! in_array($sort, self::ALLOWED_SORTS, true)) {
            return self::DEFAULT_SORT;
        }

        return $sort;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view->render('error/404', ['pageTitle' => '404 — Page Not Found']);
    }
}
