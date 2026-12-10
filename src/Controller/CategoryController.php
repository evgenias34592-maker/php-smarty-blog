<?php

declare(strict_types=1);

namespace App\Controller;

use App\Bootstrap;
use App\Http\Request;
use App\Repository\CategoryRepository;
use App\Repository\PostRepository;
use App\Service\Pagination;
use App\Service\PostSort;

final class CategoryController extends BaseController
{
    public function show(array $params, Request $request): void
    {
        $slug = $params['slug'] ?? '';
        $categoryRepo = new CategoryRepository(Bootstrap::pdo());
        $category = $categoryRepo->findBySlug($slug);
        if ($category === null) {
            $this->notFound();

            return;
        }

        $config = Bootstrap::appConfig();
        $perPage = (int) $config['per_page'];
        $sort = PostSort::resolve($request->query('sort'), $request->query('order'));
        $page = $request->queryInt('page', 1);

        $postRepo = new PostRepository(Bootstrap::pdo());
        $categoryId = (int) $category['id'];
        $total = $postRepo->countByCategoryId($categoryId);
        $pagination = Pagination::fromTotal($total, $page, $perPage);

        $posts = $postRepo->findByCategoryId(
            $categoryId,
            $sort['column'],
            $sort['direction'],
            $perPage,
            $pagination->offset()
        );

        $this->render('category/show.tpl', [
            'page_title' => $category['name'],
            'category' => $category,
            'posts' => $posts,
            'pagination' => (array) $pagination,
            'sort' => $sort['sortKey'],
            'order' => strtolower($sort['direction']),
            'category_path' => '/category/' . rawurlencode($category['slug']),
        ]);
    }
}