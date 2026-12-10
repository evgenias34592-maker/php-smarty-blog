<?php

declare(strict_types=1);

use App\Bootstrap;
use App\Controller\BaseController;
use App\Http\Request;
use App\Http\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

$basePath = dirname(__DIR__);
Bootstrap::init($basePath);

$request = new Request();
$router = new Router($request);
$match = $router->match();

if ($match === null) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    $smarty = Bootstrap::smarty();
    BaseController::assignNavCategories($smarty);
    $smarty->display('errors/404.tpl');
    exit;
}

$controller = new $match['handler']();
$method = $match['method'];

if ($method === 'index') {
    $controller->index();
} elseif ($method === 'show') {
    if ($match['handler'] === \App\Controller\CategoryController::class) {
        $controller->show($match['params'], $request);
    } else {
        $controller->show($match['params']);
    }
}