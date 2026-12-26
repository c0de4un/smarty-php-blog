<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Cache;
use App\Core\View;
use App\Repository\CategoryRepository;

final class HomeController
{
    private const CACHE_KEY = 'home_sections_v2';
    private const CACHE_TTL = 3600;
    private const ARTICLES_PER_CATEGORY = 3;

    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly Cache $cache,
        private readonly View $view,
    ) {
    }

    public function index(): void
    {
        $sections = $this->cache->remember(
            self::CACHE_KEY,
            self::CACHE_TTL,
            fn (): array => $this->categoryRepository->getLatestArticlesPerCategory(self::ARTICLES_PER_CATEGORY),
        );

        $this->view->render('home', [
            'pageTitle' => 'Blog',
            'sections'  => $sections ?? [],
        ]);
    }
}
