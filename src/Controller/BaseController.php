<?php

declare(strict_types=1);

namespace App\Controller;

use App\Bootstrap;
use App\Repository\CategoryRepository;
use Smarty;

abstract class BaseController
{
    protected function smarty(): Smarty
    {
        return Bootstrap::smarty();
    }

    protected function render(string $template, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');

        $smarty = $this->smarty();
        $categoryRepo = new CategoryRepository(Bootstrap::pdo());
        $smarty->assign('nav_categories', $categoryRepo->findAll());
        foreach ($data as $key => $value) {
            $smarty->assign($key, $value);
        }
        $smarty->display($template);
    }

    protected function notFound(): void
    {
        $this->render('errors/404.tpl', [], 404);
    }
}