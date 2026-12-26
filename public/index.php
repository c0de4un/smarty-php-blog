<?php

declare(strict_types=1);

use App\Controller\ArticleController;
use App\Controller\CategoryController;
use App\Controller\HomeController;
use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\Router;
use App\Core\View;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

// Composition root: all dependencies are wired by hand — no DI container.
$config = new Config();
$database = new Database($config);
$cache = new Cache($config);
$view = new View($config);
$router = new Router($view);

$articleRepository = new ArticleRepository($database);
$categoryRepository = new CategoryRepository($database);

$homeController = new HomeController($categoryRepository, $cache, $view);
$categoryController = new CategoryController($categoryRepository, $articleRepository, $view);
$articleController = new ArticleController($articleRepository, $view);

$view->assignGlobal('currentYear', date('Y'));

$router->addRoute('GET', '/', [$homeController, 'index']);
$router->addRoute('GET', '/category/{slug}', [$categoryController, 'show']);
$router->addRoute('GET', '/article/{slug}', [$articleController, 'show']);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (\Throwable $e) {
    error_log(sprintf('Unhandled error: %s', $e->getMessage()));
    http_response_code(500);

    try {
        $view->render('error/500', ['pageTitle' => '500 — Internal Server Error']);
    } catch (\Throwable $renderError) {
        error_log(sprintf('Error page render failed: %s', $renderError->getMessage()));
        echo 'Internal Server Error';
    }
}
