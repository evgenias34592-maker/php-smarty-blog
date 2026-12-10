<?php

declare(strict_types=1);

namespace App\Controller;

use App\Bootstrap;
use App\Repository\CategoryRepository;
use App\Repository\PostRepository;

final class HomeController extends BaseController
{
    public function index(): void
    {
        $config = Bootstrap::appConfig();
        $limit = (int) $config['home_posts_per_category'];

        $categoryRepo = new CategoryRepository(Bootstrap::pdo());
        $postRepo = new PostRepository(Bootstrap::pdo());

        $sections = [];
        foreach ($categoryRepo->findAllHavingPosts() as $category) {
            $sections[] = [
                'category' => $category,
                'posts' => $postRepo->findLatestByCategoryId((int) $category['id'], $limit),
            ];
        }

        $this->render('home/index.tpl', [
            'page_title' => 'Главная',
            'sections' => $sections,
        ]);
    }
}